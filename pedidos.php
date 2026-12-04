<?php
require "funcoes.php";

$todos = lerPedidos();
$fila = pegarFila($todos);
$proximo = proximoCodigo($todos);

// Se chegou o formulário (GET), salva e recarrega a página
if (isset($_GET["destinatario"])) {
    // o mapa é 10x10, então as coordenadas ficam entre 1 e 10
    $qx = (int)($_GET["qx"] ?? 1);
    $qy = (int)($_GET["qy"] ?? 1);
    if ($qx < 1) { $qx = 1; }
    if ($qx > 10) { $qx = 10; }
    if ($qy < 1) { $qy = 1; }
    if ($qy > 10) { $qy = 10; }

    $prio = $_GET["prio"] ?? "media";
    if ($prio != "alta" && $prio != "baixa") {
        $prio = "media";
    }

    // entregador vazio = pedido entra no final da fila; 0 = ainda não tem posição na mochila
    salvar("pedidos.txt", array(
        $proximo,
        $_GET["destinatario"],
        $_GET["endereco"] ?? "",
        $qx,
        $qy,
        $prio,
        "",
        0,
        "",
        $_GET["obs"] ?? ""
    ));
    header("Location: pedidos.php");
    exit;
}

// Se clicou em "Limpar fila", apaga só quem ainda está na fila
// (pedidos que estão em mochilas ou já foram entregues continuam)
if (isset($_GET["limpar"])) {
    $restantes = array();
    foreach ($todos as $p) {
        if ($p["entregador"] !== "") {
            $restantes[] = $p;
        }
    }
    gravarPedidos($restantes);
    header("Location: pedidos.php");
    exit;
}

$pagina = "pedidos";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pedidos · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Cadastro de entregas</h1>
        <p>Cada pedido entra no final da fila de despacho</p>
      </div>
      <div class="user">
        <span class="tag tag-acc">Fila: <?= count($fila) ?> aguardando</span>
        <span class="avatar">CS</span>
      </div>
    </header>

    <div class="grid g-21">

      <!-- FORMULÁRIO DO PEDIDO -->
      <section class="card">
        <div class="card-head">
          <h2>📋 Novo pedido</h2>
        </div>
        <form class="form" action="pedidos.php" method="get">
          <div class="fld-2">
            <div class="fld">
              <label for="rastreio">Código de rastreio</label>
              <input type="text" id="rastreio" value="<?= $proximo ?>" readonly class="mono">
            </div>
            <div class="fld">
              <label for="destinatario">Destinatário</label>
              <input type="text" id="destinatario" name="destinatario" placeholder="Nome de quem recebe" required>
            </div>
          </div>
          <div class="fld">
            <label for="endereco">Endereço de entrega</label>
            <input type="text" id="endereco" name="endereco" placeholder="Rua / Avenida, número, bairro" required>
          </div>
          <div class="fld-2">
            <div class="fld">
              <label for="qx">Quadrante X (1–10)</label>
              <input type="number" id="qx" name="qx" min="1" max="10" value="4" required>
            </div>
            <div class="fld">
              <label for="qy">Quadrante Y (1–10)</label>
              <input type="number" id="qy" name="qy" min="1" max="10" value="7" required>
            </div>
          </div>
          <div class="fld">
            <label>Prioridade</label>
            <div class="pills">
              <label class="pill alta"><input type="radio" name="prio" value="alta"><span>🔴 Alta</span></label>
              <label class="pill"><input type="radio" name="prio" value="media" checked><span>🟡 Média</span></label>
              <label class="pill baixa"><input type="radio" name="prio" value="baixa"><span>🟢 Baixa</span></label>
            </div>
          </div>
          <div class="fld">
            <label for="obs">Observações</label>
            <textarea id="obs" name="obs" placeholder="Ex.: frágil, entregar na portaria…"></textarea>
          </div>
          <div class="acoes">
            <button type="submit" class="btn btn-pri">📥 Enfileirar pedido</button>
            <button type="reset" class="btn btn-ghost">Limpar</button>
          </div>
          <p class="hint">📌 O pedido é gravado em arquivo e entra no <b>final da fila</b> — o primeiro a entrar é o primeiro a ser despachado.</p>
        </form>
      </section>

      <!-- FILA FIFO -->
      <section class="card">
        <div class="card-head">
          <h2>📥 Fila de despacho (FIFO)</h2>
          <span class="tag"><?= count($fila) ?> aguardando</span>
        </div>
        <ul class="fila">
          <?php if (count($fila) == 0): ?>
            <li class="fila-item">
              <div class="fi-info"><small>Nenhum pedido na fila.</small></div>
            </li>
          <?php endif; ?>

          <?php foreach ($fila as $i => $p):
            $dist = distancia(1, 1, $p["x"], $p["y"]);
          ?>
            <li class="fila-item<?= $i == 0 ? ' prox' : '' ?>">
              <span class="pos"><?= str_pad($i + 1, 2, "0", STR_PAD_LEFT) ?></span>
              <div class="fi-info">
                <strong class="mono"><?= h($p["codigo"]) ?></strong>
                <small><?= h($p["endereco"]) ?> · Q(<?= $p["x"] ?>,<?= $p["y"] ?>) · <?= $dist ?> quadras</small>
              </div>
              <div class="fi-badges">
                <span class="b <?= classePrioridade($p["prioridade"]) ?>"><?= nomePrioridade($p["prioridade"]) ?></span>
                <?php if ($i == 0): ?><span class="b b-acc">Próximo</span><?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
        <?php if (count($fila) > 0): ?>
          <div class="acoes" style="margin-top:14px">
            <a class="btn btn-ghost" href="pedidos.php?limpar=1">🗑️ Limpar fila</a>
          </div>
        <?php endif; ?>
      </section>

    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
