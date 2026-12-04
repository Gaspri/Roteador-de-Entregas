<?php
// ============================================================
// funcoes.php - funções usadas por todas as páginas
//
// FORMATO DOS ARQUIVOS (campos separados por ";")
//
// pedidos.txt
//   codigo;destinatario;endereco;x;y;prioridade;entregador;seq;entreguePor;obs
//   - entregador vazio   -> o pedido está na FILA (FIFO)
//   - entregador = M-001 -> o pedido está na MOCHILA desse entregador (PILHA / LIFO)
//   - entregador = #ok   -> o pedido já foi entregue
//   - seq = ordem em que o pedido entrou na mochila (maior seq = topo da pilha)
//   - entreguePor = quem fez a entrega (só preenchido quando entregador = #ok)
//
// entregadores.txt
//   id;nome;telefone;veiculo;status
// ============================================================

define("CAPACIDADE", 3);   // quantos pacotes cabem em uma mochila

// ---------- ARQUIVOS ----------

// Acrescenta uma linha no final do arquivo
function salvar($arquivo, $campos) {
    $linha = "";
    foreach ($campos as $i => $campo) {
        // troca ; por , para não quebrar a separação das colunas
        $campo = str_replace(";", ",", $campo);
        $campo = str_replace("\n", " ", $campo);
        $campo = str_replace("\r", " ", $campo);
        if ($i > 0) {
            $linha = $linha . ";";
        }
        $linha = $linha . $campo;
    }
    file_put_contents($arquivo, $linha . "\n", FILE_APPEND);
}

// Devolve as linhas do arquivo (ou uma lista vazia se ele não existe)
function listar($arquivo) {
    if (!file_exists($arquivo)) {
        return [];
    }
    return file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
}

// ---------- PEDIDOS ----------

// Lê o pedidos.txt e devolve uma lista de pedidos (cada pedido é um array associativo)
function lerPedidos() {
    $pedidos = array();

    foreach (listar("pedidos.txt") as $linha) {
        $partes = explode(";", $linha);

        // garante que a linha tem os 10 campos
        while (count($partes) < 10) {
            $partes[] = "";
        }

        $pedidos[] = array(
            "codigo"       => $partes[0],
            "destinatario" => $partes[1],
            "endereco"     => $partes[2],
            "x"            => (int)$partes[3],
            "y"            => (int)$partes[4],
            "prioridade"   => $partes[5],
            "entregador"   => $partes[6],
            "seq"          => (int)$partes[7],
            "entreguePor"  => $partes[8],
            "obs"          => $partes[9]
        );
    }
    return $pedidos;
}

// Regrava o pedidos.txt inteiro (o salvar() só acrescenta no fim)
function gravarPedidos($pedidos) {
    $texto = "";
    foreach ($pedidos as $p) {
        $campos = array(
            $p["codigo"], $p["destinatario"], $p["endereco"], $p["x"], $p["y"],
            $p["prioridade"], $p["entregador"], $p["seq"], $p["entreguePor"], $p["obs"]
        );
        $texto = $texto . implode(";", $campos) . "\n";
    }
    file_put_contents("pedidos.txt", $texto, LOCK_EX);
}

// Próximo código de rastreio: maior número já usado + 1
function proximoCodigo($pedidos) {
    $maior = 1000;
    foreach ($pedidos as $p) {
        $numero = (int)substr($p["codigo"], 4);   // "TRK-1001" -> 1001
        if ($numero > $maior) {
            $maior = $numero;
        }
    }
    return "TRK-" . ($maior + 1);
}

// FILA (FIFO): pedidos sem entregador, na ordem em que chegaram
function pegarFila($pedidos) {
    $fila = array();
    foreach ($pedidos as $p) {
        if ($p["entregador"] === "") {
            $fila[] = $p;
        }
    }
    return $fila;
}

// MOCHILA (PILHA / LIFO): pedidos do entregador, do fundo até o topo.
// O último elemento da lista é o TOPO (o que sai primeiro).
function pegarMochila($pedidos, $idEntregador) {
    $mochila = array();
    foreach ($pedidos as $p) {
        if ($p["entregador"] === $idEntregador) {
            $mochila[] = $p;
        }
    }
    return ordenarPor($mochila, "seq");
}

function contarMochila($pedidos, $idEntregador) {
    $total = 0;
    foreach ($pedidos as $p) {
        if ($p["entregador"] === $idEntregador) {
            $total++;
        }
    }
    return $total;
}

// ---------- ENTREGADORES ----------

function lerEntregadores() {
    $frota = array();

    foreach (listar("entregadores.txt") as $linha) {
        $partes = explode(";", $linha);

        while (count($partes) < 5) {
            $partes[] = "";
        }

        $frota[] = array(
            "id"      => $partes[0],
            "nome"    => $partes[1],
            "tel"     => $partes[2],
            "veiculo" => $partes[3],
            "status"  => $partes[4]
        );
    }
    return $frota;
}

function gravarEntregadores($frota) {
    $texto = "";
    foreach ($frota as $e) {
        $campos = array($e["id"], $e["nome"], $e["tel"], $e["veiculo"], $e["status"]);
        $texto = $texto . implode(";", $campos) . "\n";
    }
    file_put_contents("entregadores.txt", $texto, LOCK_EX);
}

// Próximo ID: maior número já usado + 1 (não repete ID depois de excluir)
function proximoIdEntregador($frota) {
    $maior = 0;
    foreach ($frota as $e) {
        $numero = (int)substr($e["id"], 2);   // "M-003" -> 3
        if ($numero > $maior) {
            $maior = $numero;
        }
    }
    return "M-" . str_pad($maior + 1, 3, "0", STR_PAD_LEFT);
}

// Quem está em pausa não recebe pedido; mochila cheia também não
function podeReceber($entregador, $pedidos) {
    if ($entregador["status"] === "Em Pausa") {
        return false;
    }
    return contarMochila($pedidos, $entregador["id"]) < CAPACIDADE;
}

// Deixa o status coerente: Em Rota (tem pacote) ou Disponível (mochila vazia)
function atualizarStatus($idEntregador, $pedidos) {
    $frota = lerEntregadores();
    foreach ($frota as $i => $e) {
        if ($e["id"] === $idEntregador && $e["status"] !== "Em Pausa") {
            if (contarMochila($pedidos, $idEntregador) > 0) {
                $frota[$i]["status"] = "Em Rota";
            } else {
                $frota[$i]["status"] = "Disponível";
            }
        }
    }
    gravarEntregadores($frota);
}

// Procura o nome do entregador pelo ID
function nomeEntregador($frota, $id) {
    foreach ($frota as $e) {
        if ($e["id"] === $id) {
            return $e["nome"];
        }
    }
    return $id;
}

// Classe CSS do selo de status
function classeStatus($status) {
    if ($status === "Em Rota") {
        return "b-info";
    }
    if ($status === "Em Pausa") {
        return "b-warn";
    }
    return "b-ok";
}

// ---------- PRIORIDADE ----------

// alta = 1, média = 2, baixa = 3 (quanto menor, mais urgente)
function pesoPrioridade($prioridade) {
    $p = strtolower(trim($prioridade));
    if ($p == "alta") {
        return 1;
    }
    if ($p == "baixa") {
        return 3;
    }
    return 2;
}

function nomePrioridade($prioridade) {
    $peso = pesoPrioridade($prioridade);
    if ($peso == 1) {
        return "Alta";
    }
    if ($peso == 3) {
        return "Baixa";
    }
    return "Média";
}

function classePrioridade($prioridade) {
    $peso = pesoPrioridade($prioridade);
    if ($peso == 1) {
        return "b-alta";
    }
    if ($peso == 3) {
        return "b-baixa";
    }
    return "b-media";
}

// ---------- CÁLCULOS ----------

// Distância em quadras (andando só na horizontal e na vertical)
function distancia($x1, $y1, $x2, $y2) {
    return abs($x1 - $x2) + abs($y1 - $y2);
}

function porcentagem($parte, $total) {
    if ($total == 0) {
        return 0;
    }
    $valor = round($parte * 100 / $total);
    if ($valor > 100) {
        $valor = 100;
    }
    return $valor;
}

// ORDENAÇÃO: bubble sort (do menor para o maior) pelo campo escolhido.
// Como só troca quando um é MAIOR que o outro, dois valores iguais
// não mudam de lugar (por isso dá para ordenar duas vezes em sequência).
function ordenarPor($lista, $campo) {
    $n = count($lista);
    for ($i = 0; $i < $n - 1; $i++) {
        for ($j = 0; $j < $n - 1 - $i; $j++) {
            if ($lista[$j][$campo] > $lista[$j + 1][$campo]) {
                $aux = $lista[$j];
                $lista[$j] = $lista[$j + 1];
                $lista[$j + 1] = $aux;
            }
        }
    }
    return $lista;
}

// ---------- MAPA (MATRIZ 2D) ----------

// Monta a matriz 10x10: $matriz[$y][$x] é uma lista com o que está naquele quadrante.
function montarMatriz($pedidos, $frota) {
    $matriz = array();

    // começa com todos os quadrantes vazios
    for ($y = 1; $y <= 10; $y++) {
        for ($x = 1; $x <= 10; $x++) {
            $matriz[$y][$x] = array();
        }
    }

    // central de despacho em Q(1,1)
    $matriz[1][1][] = array("tipo" => "central", "texto" => "Central · Q(1,1)");

    // pedidos que ainda não foram entregues (fila e mochilas)
    foreach ($pedidos as $p) {
        if ($p["entregador"] !== "#ok") {
            $matriz[$p["y"]][$p["x"]][] = array("tipo" => "entrega", "texto" => $p["codigo"]);
        }
    }

    // entregadores: ficam na central se a mochila está vazia,
    // ou no destino do pacote do topo (a próxima entrega)
    foreach ($frota as $e) {
        $mochila = pegarMochila($pedidos, $e["id"]);
        $x = 1;
        $y = 1;
        if (count($mochila) > 0) {
            $topo = $mochila[count($mochila) - 1];
            $x = $topo["x"];
            $y = $topo["y"];
        }
        $matriz[$y][$x][] = array("tipo" => "moto", "texto" => $e["nome"] . " · " . $e["id"]);
    }

    return $matriz;
}

// Desenha os marcadores da matriz dentro da div.mapa
function desenharMapa($matriz) {
    for ($y = 1; $y <= 10; $y++) {
        for ($x = 1; $x <= 10; $x++) {
            foreach ($matriz[$y][$x] as $n => $marcador) {
                // $n desloca um pouquinho quem divide o mesmo quadrante
                $left = ($x - 1) * 10 + 5 + $n * 3;
                $top = ($y - 1) * 10 + 5;

                if ($marcador["tipo"] == "central") {
                    $classe = "mk-central";
                    $icone = "🏢";
                } elseif ($marcador["tipo"] == "moto") {
                    $classe = "mk-moto";
                    $icone = "🛵";
                } else {
                    $classe = "mk-entrega";
                    $icone = "📦";
                }

                echo '<span class="mk ' . $classe . '" style="left:' . $left . '%;top:' . $top . '%">';
                echo $icone . '<i>' . h($marcador["texto"]) . '</i></span>';
            }
        }
    }
}

// ---------- HTML ----------

// Protege o texto digitado pelo usuário antes de mostrar na página
function h($texto) {
    return htmlspecialchars($texto);
}

// Marca o link do menu da página atual
function ativo($paginaAtual, $pagina) {
    if ($paginaAtual === $pagina) {
        return 'class="ativo"';
    }
    return "";
}
