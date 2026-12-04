<?php
require "funcoes.php";

$erro = "";

// Botões da tabela (POST): excluir, pausar e retomar
if (isset($_POST["acao"]) && isset($_POST["id"])) {
    $acao = $_POST["acao"];
    $id = $_POST["id"];
    $pedidos = lerPedidos();

    if ($acao == "excluir") {
        // não deixa excluir quem ainda tem pacote na mochila
        if (contarMochila($pedidos, $id) > 0) {
            $erro = "Esse entregador ainda tem pedidos na mochila. Registre as entregas antes de excluir.";
        } else {
            $restantes = array();
            foreach (lerEntregadores() as $e) {
                if ($e["id"] !== $id) {
                    $restantes[] = $e;
                }
            }
            gravarEntregadores($restantes);
            header("Location: entregadores.php");
            exit;
        }
    }

    if ($acao == "pausar" || $acao == "retomar") {
        $frota = lerEntregadores();
        foreach ($frota as $i => $e) {
            if ($e["id"] === $id) {
                if ($acao == "pausar") {
                    $frota[$i]["status"] = "Em Pausa";
                } elseif (contarMochila($pedidos, $id) > 0) {
                    $frota[$i]["status"] = "Em Rota";
                } else {
                    $frota[$i]["status"] = "Disponível";
                }
            }
        }
        gravarEntregadores($frota);
        header("Location: entregadores.php");
        exit;
    }
}

$frota = lerEntregadores();
$pedidos = lerPedidos();
$proximoId = proximoIdEntregador($frota);

// Se chegou o formulário (GET), valida, salva e recarrega a página
if (isset($_GET["nome"])) {
    $tel = trim($_GET["tel"] ?? "");

    // conta só os números do telefone
    $digitos = 0;
    for ($i = 0; $i < strlen($tel); $i++) {
        if (is_numeric($tel[$i])) {
            $digitos++;
        }
    }

    if ($digitos < 10 || $digitos > 11) {
        $erro = "Informe um telefone válido, com DDD.";
    } else {
        salvar("entregadores.txt", array(
            $proximoId,
            $_GET["nome"],
            $tel,
            $_GET["veiculo"] ?? "Moto",
            $_GET["status"] ?? "Disponível"
        ));
        header("Location: entregadores.php");
        exit;
    }
}

// Se clicou em "Limpar frota", apaga todos (só se ninguém tiver pacote na mochila)
if (isset($_GET["limpar"])) {
    $ocupado = false;
    foreach ($frota as $e) {
        if (contarMochila($pedidos, $e["id"]) > 0) {
            $ocupado = true;
        }
    }

    if ($ocupado) {
        $erro = "Tem entregador com pedidos na mochila. Registre as entregas antes de limpar a frota.";
    } else {
        gravarEntregadores(array());
        header("Location: entregadores.php");
        exit;
    }
}

$pagina = "entregadores";
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Entregadores · Roteador de Entregas</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🛵</text></svg>">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="app">

  <?php require "menu.php"; ?>

  <main>
    <header class="topbar">
      <div class="titulo">
        <h1>Entregadores</h1>
      </div>
      <div class="user">
        <span class="tag"><?= count($frota) ?> no vetor</span>
        <span class="avatar">CS</span>
      </div>
    </header>

    <div class="grid g-21">

      <!-- FORMULÁRIO -->
      <section class="card">
        <div class="card-head">
          <h2>🛵 Novo entregador</h2>
        </div>

        <?php if ($erro !== ""): ?>
          <div class="aviso"><?= h($erro) ?></div>
        <?php endif; ?>

        <form class="form" action="entregadores.php" method="get">
          <div class="fld">
            <label for="nome">Nome completo</label>
            <input type="text" id="nome" name="nome" placeholder="Ex.: Marina Costa" required
                   value="<?= h($_GET["nome"] ?? "") ?>">
          </div>
          <div class="fld-2">
            <div class="fld">
              <label for="ident">Identificação</label>
              <input type="text" id="ident" value="<?= $proximoId ?>" readonly class="mono">
            </div>
            <div class="fld">
              <label for="tel">Telefone / WhatsApp</label>
              <input type="tel" id="tel" name="tel" required maxlength="15"
                     placeholder="(11) 90000-0000"
                     pattern="\(?\d{2}\)?\s?\d{4,5}-?\d{4}"
                     title="Digite o DDD e o número, ex: (71) 99999-9999"
                     value="<?= h($_GET["tel"] ?? "") ?>">
            </div>
          </div>
          <div class="fld-2">
            <div class="fld">
              <label for="veiculo">Veículo</label>
              <select id="veiculo" name="veiculo">
                <option>Moto</option>
                <option>Bicicleta</option>
                <option>Van</option>
              </select>
            </div>
            <div class="fld">
              <label for="status">Status inicial</label>
              <select id="status" name="status">
                <option selected>Disponível</option>
                <option>Em Pausa</option>
              </select>
            </div>
          </div>
          <div class="acoes">
            <button type="submit" class="btn btn-pri">✅ Cadastrar no vetor</button>
            <button type="reset" class="btn btn-ghost">Limpar</button>
          </div>
        </form>
      </section>

      <!-- VETOR DA FROTA -->
      <section class="card">
        <div class="card-head">
          <h2>🗂️ Vetor da frota</h2>
          <span class="tag"><?= count($frota) ?> registros</span>
        </div>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead>
              <tr>
                <th>ID</th><th>Nome</th><th>Telefone</th><th>Veículo</th>
                <th>Mochila</th><th>Status</th><th></th><th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($frota) == 0): ?>
                <tr><td colspan="8">Nenhum entregador cadastrado ainda.</td></tr>
              <?php endif; ?>

              <?php foreach ($frota as $e): ?>
                <tr>
                  <td class="mono"><?= h($e["id"]) ?></td>
                  <td><?= h($e["nome"]) ?></td>
                  <td><?= h($e["tel"]) ?></td>
                  <td><?= h($e["veiculo"]) ?></td>
                  <td class="num"><?= contarMochila($pedidos, $e["id"]) ?>/<?= CAPACIDADE ?></td>
                  <td><span class="b <?= classeStatus($e["status"]) ?>"><?= h($e["status"]) ?></span></td>
                  <td>
                    <form method="post" action="entregadores.php" style="display:inline;margin:0">
                      <input type="hidden" name="id" value="<?= h($e["id"]) ?>">
                      <?php if ($e["status"] === "Em Pausa"): ?>
                        <input type="hidden" name="acao" value="retomar">
                        <button type="submit" class="btn btn-ghost" title="Voltar ao trabalho">▶️</button>
                      <?php else: ?>
                        <input type="hidden" name="acao" value="pausar">
                        <button type="submit" class="btn btn-ghost" title="Colocar em pausa">⏸️</button>
                      <?php endif; ?>
                    </form>
                  </td>
                  <td>
                    <form method="post" action="entregadores.php" style="display:inline;margin:0">
                      <input type="hidden" name="id" value="<?= h($e["id"]) ?>">
                      <input type="hidden" name="acao" value="excluir">
                      <button type="submit" class="btn btn-ghost" title="Excluir entregador">🗑️</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if (count($frota) > 0): ?>
          <div class="acoes" style="margin-top:14px">
            <a class="btn btn-ghost" href="entregadores.php?limpar=1">🗑️ Limpar frota</a>
          </div>
        <?php endif; ?>
        <p class="hint" style="margin-top:14px">🧠 "Em Rota" e "Disponível" mudam sozinhos conforme a mochila. Use ⏸️ para pausar e ▶️ para voltar — o vetor é regravado no arquivo a cada mudança.</p>
      </section>
    </div>

    <footer class="rodape">
      Roteador de Entregas · Frota Urbana · Logística
    </footer>
  </main>
</div>
</body>
</html>
