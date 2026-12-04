<?php
require "funcoes.php";

$pedidos = lerPedidos();
$frota = lerEntregadores();

// ----- contagem geral dos pedidos -----
$total = count($pedidos);
$entregues = 0;
$naFila = 0;
$nasMochilas = 0;
$distTotal = 0;       // soma das distâncias central → destino dos pedidos entregues
$altaTotal = 0;
$altaEntregues = 0;

foreach ($pedidos as $p) {
    if ($p["entregador"] === "") {
        $naFila++;
    } elseif ($p["entregador"] === "#ok") {
        $entregues++;
        $distTotal = $distTotal + distancia(1, 1, $p["x"], $p["y"]);
    } else {
        $nasMochilas++;
    }

    if (pesoPrioridade($p["prioridade"]) == 1) {
        $altaTotal++;
        if ($p["entregador"] === "#ok") {
            $altaEntregues++;
        }
    }
}

// ----- desempenho de cada entregador -----
$desempenho = array();
$maisEntregas = 0;
$nDisponivel = 0;
$nRota = 0;
$nPausa = 0;

foreach ($frota as $e) {
    $qtd = 0;
    $soma = 0;
    foreach ($pedidos as $p) {
        if ($p["entregador"] === "#ok" && $p["entreguePor"] === $e["id"]) {
            $qtd++;
            $soma = $soma + distancia(1, 1, $p["x"], $p["y"]);
        }
    }

    $media = 0;
    if ($qtd > 0) {
        $media = round($soma / $qtd, 1);
    }
    if ($qtd > $maisEntregas) {
        $maisEntregas = $qtd;
    }

    if ($e["status"] === "Em Rota") {
        $nRota++;
    } elseif ($e["status"] === "Em Pausa") {
        $nPausa++;
    } else {
        $nDisponivel++;
    }

    $desempenho[] = array(
        "id"       => $e["id"],
        "nome"     => $e["nome"],
        "entregas" => $qtd,
        "media"    => $media,
        "mochila"  => contarMochila($pedidos, $e["id"]),
        "status"   => $e["status"]
    );
}

// ----- porcentagens -----
$totalFrota = count($frota);
$pDisponivel = porcentagem($nDisponivel, $totalFrota);
$pRota = porcentagem($nRota, $totalFrota);
$pPausa = porcentagem($nPausa, $totalFrota);

// a rosca é um gráfico feito só com CSS (conic-gradient)
$fim1 = $pDisponivel;
$fim2 = $pDisponivel + $pRota;
$rosca = "conic-gradient(var(--ok) 0 " . $fim1 . "%, var(--info) " . $fim1 . "% " . $fim2 . "%, var(--warn) " . $fim2 . "% 100%)";
if ($totalFrota == 0) {
    $rosca = "conic-gradient(#64748b 0 100%)";
}

$pEntregas = porcentagem($entregues, $total);
$pAlta = porcentagem($altaEntregues, $altaTotal);
$pOcupacao = porcentagem($nasMochilas, $totalFrota * CAPACIDADE);
$pAtiva = porcentagem($nRota, $totalFrota);

$pagina = "estatisticas";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Estatísticas · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Estatísticas da frota</h1>
        <p>Produtividade calculada a partir dos pedidos e entregadores salvos</p>
      </div>
      <div class="user">
        <span class="avatar">CS</span>
      </div>
    </header>

    <!-- KPIs -->
    <section class="kpis">
      <article class="card kpi"><span class="kpi-top">📦 Entregas concluídas</span><b><?= $entregues ?></b></article>
      <article class="card kpi"><span class="kpi-top">📥 Na fila</span><b><?= $naFila ?></b></article>
      <article class="card kpi"><span class="kpi-top">🎒 Nas mochilas</span><b><?= $nasMochilas ?></b></article>
      <article class="card kpi"><span class="kpi-top">🛣️ Distância total</span><b><?= $distTotal ?><small class="un"> quadras</small></b></article>
    </section>

    <div class="grid g3">

      <!-- BARRAS -->
      <section class="card">
        <div class="card-head"><h2>📦 Entregas por entregador</h2><span class="tag">total</span></div>
        <div class="barras">
          <?php foreach ($desempenho as $d): ?>
            <?php
            $altura = 0;
            if ($maisEntregas > 0) {
                $altura = round($d["entregas"] * 75 / $maisEntregas);
            }
            ?>
            <div class="bar"><i><?= $d["entregas"] ?></i><div class="fill" style="height:<?= $altura ?>%"></div><b><?= h($d["nome"]) ?></b></div>
          <?php endforeach; ?>
          <?php if (count($desempenho) == 0): ?>
            <p class="vazio">Sem dados.</p>
          <?php endif; ?>
        </div>
      </section>

      <!-- ROSCA -->
      <section class="card">
        <div class="card-head"><h2>🛵 Status da frota</h2><span class="tag">agora</span></div>
        <div class="donut" style="background:<?= $rosca ?>">
          <div class="donut-buraco"><b><?= $totalFrota ?></b><small>entregadores</small></div>
        </div>
        <div class="leg-row"><span class="dot ok"></span> Disponível <b><?= $nDisponivel ?> · <?= $pDisponivel ?>%</b></div>
        <div class="leg-row"><span class="dot info"></span> Em Rota <b><?= $nRota ?> · <?= $pRota ?>%</b></div>
        <div class="leg-row"><span class="dot warn"></span> Em Pausa <b><?= $nPausa ?> · <?= $pPausa ?>%</b></div>
      </section>

      <!-- META -->
      <section class="card">
        <div class="card-head"><h2>🎯 Andamento</h2></div>
        <div class="meta-linha"><span>Entregas</span><span class="prog"><i style="width:<?= $pEntregas ?>%"></i></span><b><?= $pEntregas ?>%</b></div>
        <div class="meta-linha"><span>Prior. ALTA</span><span class="prog"><i style="width:<?= $pAlta ?>%"></i></span><b><?= $pAlta ?>%</b></div>
        <div class="meta-linha"><span>Ocupação</span><span class="prog"><i style="width:<?= $pOcupacao ?>%"></i></span><b><?= $pOcupacao ?>%</b></div>
        <div class="meta-linha"><span>Frota em rota</span><span class="prog"><i style="width:<?= $pAtiva ?>%"></i></span><b><?= $pAtiva ?>%</b></div>
      </section>
    </div>

    <!-- DESEMPENHO INDIVIDUAL -->
    <section class="card">
      <div class="card-head">
        <h2>📊 Desempenho individual</h2>
        <span class="tag">vetor da frota</span>
      </div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead>
            <tr><th>Entregador</th><th>Entregas</th><th>% do total</th><th>Mochila</th><th>Dist. média</th><th>Status</th></tr>
          </thead>
          <tbody>
            <?php foreach ($desempenho as $d): ?>
              <?php $parte = porcentagem($d["entregas"], $entregues); ?>
              <tr>
                <td><?= h($d["nome"]) ?> <small class="mono"><?= h($d["id"]) ?></small></td>
                <td class="num"><?= $d["entregas"] ?></td>
                <td><span class="prog prog-md"><i style="width:<?= $parte ?>%"></i></span> <b><?= $parte ?>%</b></td>
                <td class="num"><?= $d["mochila"] ?>/<?= CAPACIDADE ?></td>
                <td class="num"><?= $d["media"] ?> quadras</td>
                <td><span class="b <?= classeStatus($d["status"]) ?>"><?= h($d["status"]) ?></span></td>
              </tr>
            <?php endforeach; ?>
            <?php if (count($desempenho) == 0): ?>
              <tr><td colspan="6" class="vazio">Nenhum entregador cadastrado.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
