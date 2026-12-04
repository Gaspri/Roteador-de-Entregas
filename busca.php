<?php
require "funcoes.php";

$pedidos = lerPedidos();
$frota = lerEntregadores();
$fila = pegarFila($pedidos);

// BUSCA LINEAR: compara um por um até achar o código
function buscarPedido($pedidos, $codigo) {
    $comparacoes = 0;
    foreach ($pedidos as $p) {
        $comparacoes++;
        if ($p["codigo"] == $codigo) {
            return array("pedido" => $p, "comparacoes" => $comparacoes);
        }
    }
    return null;
}

// Mostra uma lista de pedidos (usada nas duas ordenações)
function mostrarLista($lista) {
    if (count($lista) == 0) {
        echo '<p class="vazio">Fila vazia.</p>';
        return;
    }

    echo '<ul class="fila">';
    foreach ($lista as $n => $p) {
        echo '<li class="fila-item">';
        echo '<span class="pos">' . str_pad($n + 1, 2, "0", STR_PAD_LEFT) . '</span>';
        echo '<div class="fi-info">';
        echo '<strong class="mono">' . h($p["codigo"]) . '</strong>';
        echo '<small>' . h($p["endereco"]) . ' · Q(' . $p["x"] . ',' . $p["y"] . ') · ' . $p["distancia"] . ' quadras</small>';
        echo '</div>';
        echo '<div class="fi-badges"><span class="b ' . classePrioridade($p["prioridade"]) . '">' . nomePrioridade($p["prioridade"]) . '</span></div>';
        echo '</li>';
    }
    echo '</ul>';
}

// ----- busca -----
$cod = "";
$resultado = null;
$situacao = "";
$posicaoNaFila = 0;

if (isset($_GET["cod"])) {
    $cod = strtoupper(trim($_GET["cod"]));
    $resultado = buscarPedido($pedidos, $cod);

    if ($resultado != null) {
        $p = $resultado["pedido"];

        if ($p["entregador"] === "") {
            // descobre a posição dele na fila
            foreach ($fila as $i => $f) {
                if ($f["codigo"] === $p["codigo"]) {
                    $posicaoNaFila = $i + 1;
                }
            }
            $situacao = "Na fila (" . $posicaoNaFila . "º)";
        } elseif ($p["entregador"] === "#ok") {
            $situacao = "Entregue por " . nomeEntregador($frota, $p["entreguePor"]);
        } else {
            $situacao = "Na mochila de " . nomeEntregador($frota, $p["entregador"]);
        }
    }
}

// ----- ordenação da fila -----
// guarda em cada pedido o peso da prioridade e a distância até a central
$lista = array();
foreach ($fila as $p) {
    $p["peso"] = pesoPrioridade($p["prioridade"]);
    $p["distancia"] = distancia(1, 1, $p["x"], $p["y"]);
    $lista[] = $p;
}

$porDistancia = ordenarPor($lista, "distancia");

// primeiro ordena por distância e depois por prioridade:
// quem tem a mesma prioridade continua em ordem de distância
$porPrioridade = ordenarPor($porDistancia, "peso");

$pagina = "busca";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Busca · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Busca e ordenação</h1>
        <p>Busca linear por rastreio · ordenação por prioridade e distância</p>
      </div>
      <div class="user">
        <span class="avatar">CS</span>
      </div>
    </header>

    <div class="grid g2">

      <!-- BUSCA -->
      <section class="card">
        <div class="card-head">
          <h2>🔎 Buscar entrega por rastreio</h2>
          <span class="tag">busca linear</span>
        </div>

        <form class="form" action="busca.php" method="get">
          <div class="busca-linha">
            <div class="fld">
              <label for="cod">Código de rastreio</label>
              <input type="text" id="cod" name="cod" class="mono" placeholder="TRK-1001" value="<?= h($cod) ?>">
            </div>
            <button type="submit" class="btn btn-pri">🔎 Buscar</button>
          </div>
        </form>

        <?php if ($cod != ""): ?>
          <div class="card card-resultado">
            <?php if ($resultado != null): ?>
              <div class="card-head">
                <h2>✅ Resultado da busca</h2>
                <span class="tag">encontrado · <?= $resultado["comparacoes"] ?> comparação(ões)</span>
              </div>
              <div class="res-linha"><span>Código</span><b class="mono"><?= h($resultado["pedido"]["codigo"]) ?></b></div>
              <div class="res-linha"><span>Situação</span><b><?= h($situacao) ?></b></div>
              <div class="res-linha"><span>Destinatário</span><b><?= h($resultado["pedido"]["destinatario"]) ?></b></div>
              <div class="res-linha"><span>Endereço</span><b><?= h($resultado["pedido"]["endereco"]) ?></b></div>
              <div class="res-linha"><span>Quadrante</span><b>Q(<?= $resultado["pedido"]["x"] ?>,<?= $resultado["pedido"]["y"] ?>)</b></div>
              <div class="res-linha"><span>Prioridade</span><b><?= nomePrioridade($resultado["pedido"]["prioridade"]) ?></b></div>
              <?php if ($resultado["pedido"]["obs"] != ""): ?>
                <div class="res-linha"><span>Observações</span><b><?= h($resultado["pedido"]["obs"]) ?></b></div>
              <?php endif; ?>
            <?php else: ?>
              <div class="card-head">
                <h2>❌ Resultado da busca</h2>
                <span class="tag">não encontrado · <?= count($pedidos) ?> comparação(ões)</span>
              </div>
              <p class="vazio">Nenhum pedido com o código <?= h($cod) ?>.</p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </section>

      <!-- ORDENAÇÃO -->
      <section class="card">
        <div class="card-head">
          <h2>🔤 Ordenar fila por prioridade</h2>
          <span class="tag">Alta → Baixa</span>
        </div>
        <?php mostrarLista($porPrioridade); ?>

        <div class="card-head card-head-sec">
          <h2>📐 Ordenar por distância</h2>
          <span class="tag">mais perto primeiro</span>
        </div>
        <?php mostrarLista($porDistancia); ?>
      </section>

    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
