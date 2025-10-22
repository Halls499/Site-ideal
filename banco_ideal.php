<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username = "root";
$password = "";

// Conectar e criar banco
$conn = new mysqli($servername, $username, $password);
if ($conn->connect_error) die("Conexão falhou: " . $conn->connect_error);

$conn->query("CREATE DATABASE IF NOT EXISTS BD_Pedidos");
$conn->select_db("BD_Pedidos");

// Criar tabelas
$conn->query("CREATE TABLE IF NOT EXISTS TAB_Clientes (
    ID_Cliente INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    Nome VARCHAR(50) NOT NULL,
    Email VARCHAR(100) NOT NULL
)");
$conn->query("CREATE TABLE IF NOT EXISTS TAB_Produtos (
    ID_Produto INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    Nome VARCHAR(50) NOT NULL,
    Descricao VARCHAR(150) NOT NULL,
    quantidade INT NOT NULL
)");
$conn->query("CREATE TABLE IF NOT EXISTS TAB_Pedidos (
    ID_Pedido INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    FK_Cliente INT,
    FK_Produto INT,
    FOREIGN KEY (FK_Cliente) REFERENCES TAB_Clientes(ID_Cliente),
    FOREIGN KEY (FK_Produto) REFERENCES TAB_Produtos(ID_Produto)
)");
$conn->query("CREATE TABLE IF NOT EXISTS TAB_Vendas (
    ID_Venda INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    FK_Pedido INT,
    FOREIGN KEY (FK_Pedido) REFERENCES TAB_Pedidos(ID_Pedido)
)");
$conn->query("CREATE TABLE IF NOT EXISTS TAB_Pagamento (
    ID_Pagamento INT AUTO_INCREMENT PRIMARY KEY NOT NULL,
    FormaPag ENUM('Cartão','Dinheiro','PIX') NOT NULL,
    FK_Venda INT,
    FOREIGN KEY (FK_Venda) REFERENCES TAB_Vendas(ID_Venda)
)");

// Inserir produtos (apenas se não existirem)
$produtos = [
    ["Adesivo blackout", "Fachada de Comércio", 10],
    ["Adesivo impressão", "Com meio corte", 15],
    ["Banner com lona personalizada", "Banner com lona personalizada", 5],
    ["Cardápio plastificado 15X20cm", "Cardápio plastificado 15X20cm", 20],
    ["Cardápio PVC 20X30cm", "Cardápio PVC compacto 20X30cm", 10],
    ["Cartão de visita 300g", "Cartão em Papel Couchê 300g, com Impressão Colorida e Brilho Total Frente", 50],
    ["Cartão de visita 300g", "Cartão em Papel Couchê 300g, com Impressão Colorida Frente e Verso", 50],
    ["Crachá em PVC 0,5mm", "Crachá em PVC 0,5mm com cordão personalizado", 30],
    ["Crachá em PVC 0,5mm", "Crachá em PVC 0,5mm com cordão personalizado", 30],
    ["Panfleto 10X14cm", "Papel Couchê 90g - Colorido Frente", 100],
    ["Panfleto 10X14cm", "Papel Couchê 90g - Colorido Frente e Verso", 100]
];

foreach ($produtos as $p) {
    $nome = $conn->real_escape_string($p[0]);
    $desc = $conn->real_escape_string($p[1]);
    $quant = $p[2];

    // Evita duplicação
    $res = $conn->query("SELECT ID_Produto FROM TAB_Produtos WHERE Nome='$nome'");
    if ($res->num_rows == 0) {
        $conn->query("INSERT INTO TAB_Produtos (Nome, Descricao, quantidade) VALUES ('$nome','$desc',$quant)");
    }
}

// ====== PROCESSAR FORMULÁRIO DE PEDIDO ======
$mensagem = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente = $_POST['cliente'];
    $email = $_POST['email'];
    $endereco = $_POST['endereco'];
    $fk_produto = (int)$_POST['fk_produto'];
    $quantidade = (int)$_POST['quantidade'];
    $pagamento = $_POST['pagamento'];
    $observacoes = $_POST['observacoes'];

    // Inserir cliente
    $stmt = $conn->prepare("INSERT INTO TAB_Clientes (Nome, Email) VALUES (?, ?)");
    $stmt->bind_param("ss", $cliente, $email);
    $stmt->execute();
    $id_cliente = $stmt->insert_id;
    $stmt->close();

    // Inserir pedido
    $stmt = $conn->prepare("INSERT INTO TAB_Pedidos (FK_Cliente, FK_Produto) VALUES (?, ?)");
    $stmt->bind_param("ii", $id_cliente, $fk_produto);
    $stmt->execute();
    $id_pedido = $stmt->insert_id;
    $stmt->close();

    // Inserir venda
    $stmt = $conn->prepare("INSERT INTO TAB_Vendas (FK_Pedido) VALUES (?)");
    $stmt->bind_param("i", $id_pedido);
    $stmt->execute();
    $id_venda = $stmt->insert_id;
    $stmt->close();

    // Inserir pagamento
    $stmt = $conn->prepare("INSERT INTO TAB_Pagamento (FormaPag, FK_Venda) VALUES (?, ?)");
    $stmt->bind_param("si", $pagamento, $id_venda);
    $stmt->execute();
    $stmt->close();

    $mensagem = "Pedido enviado com sucesso!";
}

// ====== PEGAR PRODUTOS PARA EXIBIÇÃO ======
$produtos_site = [];
$res = $conn->query("SELECT ID_Produto, Nome, Descricao, quantidade FROM TAB_Produtos");
while ($row = $res->fetch_assoc()) $produtos_site[] = $row;

$conn->close();

echo $mensagem;
?>