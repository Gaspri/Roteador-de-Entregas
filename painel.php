<?php
require "funcoes.php";

$pedidos = lerPedidos();
$frota = lerEntregadores();

// ----- contagem dos pedidos -----
$naFila = 0;
$concluidas = 0;
foreach ($pedidos as $p) {
    if ($p["entregador"] === "") {
        $naFila++;
    } elseif ($p["entregador"] === "#ok") {
        $concluidas++;
    }
}
$total = count($pedidos);
$pct = porcentagem($concluidas, $total);

// ----- contagem da frota -----
$emRota = 0;
$disponiveis = 0;
foreach ($frota as $e) {
    if ($e["status"] === "Em Rota") {
        $emRota++;
    } elseif ($e["status"] === "Disponível") {
        $disponiveis++;
    }
}

$fila = pegarFila($pedidos);
$matriz = montarMatriz($pedidos, $frota);
$pagina = "painel";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Painel · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Painel de controle</h1>
        <p>Visão geral da central de despacho</p>
      </div>
      <div class="user">
        <span class="avatar">CS</span>
      </div>
    </header>

    <section class="kpis">
      <article class="card kpi">
        <span class="kpi-top">📦 Pedidos na fila</span>
        <b><?= $naFila ?></b>
        <small>de <?= $total ?> pedidos cadastrados</small>
      </article>
      <article class="card kpi">
        <span class="kpi-top">🚀 Em rota agora</span>
        <b><?= $emRota ?></b>
        <small>Entregador(es)</small>
      </article>
      <article class="card kpi">
        <span class="kpi-top">✅ Concluídas</span>
        <b><?= $concluidas ?></b>
        <small><?= $pct ?>% dos pedidos</small>
      </article>
      <article class="card kpi">
        <span class="kpi-top">🛵 Disponíveis</span>
        <b><?= $disponiveis ?><small class="kpi-total">/<?= count($frota) ?></small></b>
        <small>Entregadores cadastrados</small>
      </article>
    </section>

    <div class="grid g-21">
      <section class="card">
        <div class="card-head">
          <h2>📥 Fila de despacho</h2>
          <a class="card-link" href="pedidos.php">Fila completa →</a>
        </div>
        <ul class="fila">
          <?php foreach ($fila as $i => $p): ?>
            <li class="fila-item<?= $i == 0 ? ' prox' : '' ?>">
              <span class="pos"><?= str_pad($i + 1, 2, "0", STR_PAD_LEFT) ?></span>
              <div class="fi-info">
                <strong class="mono"><?= h($p["codigo"]) ?></strong>
                <small><?= h($p["endereco"]) ?> · Q(<?= $p["x"] ?>,<?= $p["y"] ?>)</small>
              </div>
              <div class="fi-badges">
                <span class="b <?= classePrioridade($p["prioridade"]) ?>"><?= nomePrioridade($p["prioridade"]) ?></span>
              </div>
            </li>
          <?php endforeach; ?>
          <?php if (count($fila) == 0): ?>
            <li class="vazio">Nenhum pedido na fila.</li>
          <?php endif; ?>
        </ul>
      </section>

      <section class="card">
        <div class="card-head">
          <h2>🛵 Frota agora</h2>
          <a class="card-link" href="entregadores.php">Gerenciar →</a>
        </div>
        <ul class="frota">
          <?php foreach ($frota as $e): ?>
            <li>
              <span class="fi-info"><?= h($e["nome"]) ?></span>
              <span class="b <?= classeStatus($e["status"]) ?>"><?= h($e["status"]) ?></span>
            </li>
          <?php endforeach; ?>
          <?php if (count($frota) == 0): ?>
            <li class="vazio">Nenhum entregador cadastrado.</li>
          <?php endif; ?>
        </ul>
      </section>
    </div>

    <div class="grid g-21">
      <section class="card">
        <div class="card-head">
          <h2>🗺️ Mapa · matriz 10×10</h2>
          <a class="card-link" href="mapa.php">Ver mapa →</a>
        </div>
        <div class="mapa-box">
          <div class="eixo-y" aria-hidden="true">
            <span>1</span><span>2</span><span>3</span><span>4</span><span>5</span><span>6</span><span>7</span><span>8</span><span>9</span><span>10</span>
          </div>
          <div class="mapa">
            <?php desenharMapa($matriz); ?>
          </div>
          <div class="eixo-x" aria-hidden="true">
            <span>A</span><span>B</span><span>C</span><span>D</span><span>E</span><span>F</span><span>G</span><span>H</span><span>I</span><span>J</span>
          </div>
        </div>
        <div class="legenda">
          <span><i class="chip chip-acc"></i> Central</span>
          <span><i class="chip chip-info"></i> Entregador</span>
          <span><i class="chip chip-ok"></i> Ponto de entrega</span>
        </div>
      </section>
    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
