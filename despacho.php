<?php
require "funcoes.php";

// ===== AÇÕES =====

// DESPACHAR: tira o primeiro da fila (FIFO) e coloca no topo da mochila (push)
function despachar($idEntregador) {
    $pedidos = lerPedidos();
    $fila = pegarFila($pedidos);

    if (count($fila) == 0) {
        return "A fila está vazia.";
    }

    foreach (lerEntregadores() as $e) {
        if ($e["id"] === $idEntregador) {
            if (!podeReceber($e, $pedidos)) {
                return $e["nome"] . " não está disponível.";
            }

            $primeiro = $fila[0];   // FIFO: o primeiro da fila é o que sai

            // acha o maior seq para o novo pacote ficar no topo da pilha
            $maiorSeq = 0;
            foreach ($pedidos as $p) {
                if ($p["seq"] > $maiorSeq) {
                    $maiorSeq = $p["seq"];
                }
            }

            foreach ($pedidos as $i => $p) {
                if ($p["codigo"] === $primeiro["codigo"]) {
                    $pedidos[$i]["entregador"] = $idEntregador;
                    $pedidos[$i]["seq"] = $maiorSeq + 1;
                }
            }

            gravarPedidos($pedidos);
            atualizarStatus($idEntregador, $pedidos);
            return "Pedido " . $primeiro["codigo"] . " atribuído a " . $e["nome"] . ".";
        }
    }

    return "Selecione um entregador.";
}

// ENTREGAR: tira o pacote do topo da mochila (LIFO / pop)
function entregar($idEntregador) {
    $pedidos = lerPedidos();
    $mochila = pegarMochila($pedidos, $idEntregador);

    if (count($mochila) == 0) {
        return "A mochila está vazia.";
    }

    $topo = $mochila[count($mochila) - 1];   // LIFO: sai o último que entrou

    foreach ($pedidos as $i => $p) {
        if ($p["codigo"] === $topo["codigo"]) {
            $pedidos[$i]["entregador"] = "#ok";
            $pedidos[$i]["entreguePor"] = $idEntregador;
        }
    }

    gravarPedidos($pedidos);
    atualizarStatus($idEntregador, $pedidos);
    return "Entrega do pedido " . $topo["codigo"] . " registrada.";
}

// ===== FORMULÁRIOS (POST) =====
// Depois de agir, redireciona para a página não repetir a ação ao apertar F5
if (isset($_POST["acao"])) {
    $id = $_POST["entregador"] ?? "";
    $aviso = "";

    if ($_POST["acao"] == "despachar") {
        $aviso = despachar($id);
    }
    if ($_POST["acao"] == "entregar") {
        $aviso = entregar($id);
    }

    header("Location: despacho.php?aviso=" . urlencode($aviso));
    exit;
}

$aviso = $_GET["aviso"] ?? "";

$pedidos = lerPedidos();
$frota = lerEntregadores();
$fila = pegarFila($pedidos);

// entregadores que podem receber pacote agora
$livres = array();
foreach ($frota as $e) {
    if (podeReceber($e, $pedidos)) {
        $livres[] = $e;
    }
}

$proximo = null;
if (count($fila) > 0) {
    $proximo = $fila[0];
}

$pagina = "despacho";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Despacho · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Despacho</h1>
        <p>O primeiro da fila vai para o topo da mochila · a entrega sai do topo</p>
      </div>
      <div class="user">
        <span class="tag tag-acc">Fila: <?= count($fila) ?> · Livres: <?= count($livres) ?></span>
        <span class="avatar">CS</span>
      </div>
    </header>

    <?php if ($aviso !== ""): ?>
      <div class="aviso acc">🚀 <span><?= h($aviso) ?></span></div>
    <?php elseif ($proximo !== null): ?>
      <div class="aviso acc">🚀 <span><?= h($proximo["codigo"]) ?> pronto para atribuição — selecione um entregador disponível.</span></div>
    <?php endif; ?>

    <div class="grid g-21">

      <!-- FILA (FIFO) -->
      <section class="card">
        <div class="card-head">
          <h2>📥 Fila de despacho</h2>
          <span class="tag">sai sempre da frente</span>
        </div>
        <ul class="fila">
          <?php foreach ($fila as $n => $p): ?>
            <li class="fila-item <?= $n == 0 ? 'prox' : '' ?>">
              <span class="pos"><?= str_pad($n + 1, 2, "0", STR_PAD_LEFT) ?></span>
              <div class="fi-info">
                <strong class="mono"><?= h($p["codigo"]) ?></strong>
                <small><?= h($p["destinatario"]) ?> · <?= h($p["endereco"]) ?> · Q(<?= $p["x"] ?>,<?= $p["y"] ?>)</small>
              </div>
              <div class="fi-badges">
                <span class="b <?= classePrioridade($p["prioridade"]) ?>"><?= nomePrioridade($p["prioridade"]) ?></span>
                <?php if ($n == 0): ?><span class="b b-acc">Próximo</span><?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
          <?php if (count($fila) == 0): ?>
            <li class="vazio">Nenhum pedido na fila.</li>
          <?php endif; ?>
        </ul>
      </section>

      <div class="col">

        <!-- ENTREGADORES DISPONÍVEIS -->
        <section class="card">
          <div class="card-head">
            <h2>🛵 Entregadores disponíveis</h2>
            <span class="tag"><?= count($livres) ?> livres</span>
          </div>
          <form action="despacho.php" method="post">
            <input type="hidden" name="acao" value="despachar">
            <?php foreach ($livres as $n => $e): ?>
              <label class="radio-card">
                <input type="radio" name="entregador" value="<?= h($e["id"]) ?>" <?= $n == 0 ? 'checked' : '' ?>>
                <span class="rc-body">
                  <span class="avatar sm"><?= h(strtoupper(substr($e["nome"], 0, 2))) ?></span>
                  <span class="rc-info">
                    <strong><?= h($e["nome"]) ?></strong>
                    <small><?= h($e["id"]) ?> · <?= h($e["veiculo"]) ?> · mochila <?= contarMochila($pedidos, $e["id"]) ?>/<?= CAPACIDADE ?></small>
                  </span>
                  <span class="b <?= classeStatus($e["status"]) ?>"><?= h($e["status"]) ?></span>
                </span>
              </label>
            <?php endforeach; ?>
            <?php if (count($livres) == 0): ?>
              <p class="vazio">Nenhum entregador disponível.</p>
            <?php endif; ?>
            <div class="acoes mt">
              <button type="submit" class="btn btn-pri" <?= (count($livres) == 0 || count($fila) == 0) ? 'disabled' : '' ?>>
                🚀 Despachar <?= $proximo !== null ? h($proximo["codigo"]) : "" ?> (push)
              </button>
            </div>
          </form>
        </section>

        <!-- MOCHILAS (LIFO) -->
        <?php foreach ($frota as $e): ?>
          <?php $m = pegarMochila($pedidos, $e["id"]); ?>
          <?php if (count($m) > 0): ?>
            <section class="card">
              <div class="card-head">
                <h2>🎒 Mochila (pilha) — <?= h($e["nome"]) ?></h2>
                <span class="tag"><?= h($e["status"]) ?> · <?= count($m) ?> pacotes</span>
              </div>
              <ol class="pilha">
                <?php for ($n = count($m) - 1; $n >= 0; $n--): ?>
                  <?php $p = $m[$n]; ?>
                  <li class="caixa <?= $n == count($m) - 1 ? 'topo' : '' ?>">
                    <?php if ($n == count($m) - 1): ?><span class="tag-topo">TOPO · SAI PRIMEIRO</span><?php endif; ?>
                    <div class="fi-info">
                      <strong class="mono"><?= h($p["codigo"]) ?></strong>
                      <small><?= h($p["endereco"]) ?> · Q(<?= $p["x"] ?>,<?= $p["y"] ?>)</small>
                    </div>
                    <span class="b <?= classePrioridade($p["prioridade"]) ?>"><?= nomePrioridade($p["prioridade"]) ?></span>
                  </li>
                <?php endfor; ?>
              </ol>
              <form action="despacho.php" method="post" class="acoes mt">
                <input type="hidden" name="acao" value="entregar">
                <input type="hidden" name="entregador" value="<?= h($e["id"]) ?>">
                <button type="submit" class="btn btn-pri">📤 Registrar entrega (pop)</button>
              </form>
            </section>
          <?php endif; ?>
        <?php endforeach; ?>

      </div>
    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
