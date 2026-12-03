# Estrela Pet - Clínica Veterinária

Site institucional e sistema de gestão da clínica veterinária **Estrela Pet** (Cajamar - SP), desenvolvido em HTML, CSS, PHP e SQLite.

## Como executar
Com PHP instalado:
```bash
php -S localhost:8000
```
Ou usando Docker com o `Dockerfile` incluído.

## Acesso ao Sistema
- **Link:** `sistema/login.php`
- **E-mail:** `admin@estrelapet.com.br`
- **Senha:** `admin123`

## Estrutura do Projeto
```text
estrela-pet-simplificado/
├── index.php             # Site principal e formulário de contato
├── conexao.php           # Conexão com o banco SQLite e dados iniciais
├── verifica_login.php    # Proteção das páginas do sistema
├── css/
│   └── style.css         # Estilos do site e do sistema
├── banco/
│   └── schema.sql        # Tabelas do banco de dados
├── uploads/
│   └── pets/             # Fotos enviadas dos pets
├── sistema/
│   ├── login.php         # Tela de login
│   ├── logout.php        # Sair do sistema
│   ├── dashboard.php     # Painel geral
│   ├── tutores.php       # Cadastro de tutores
│   ├── pets.php          # Cadastro de pets com foto e histórico
│   ├── veterinarios.php  # Cadastro de veterinários
│   ├── consultas.php     # Agendamento de consultas
│   ├── prontuario.php    # Prontuário eletrônico
│   ├── estoque.php       # Controle de estoque de medicamentos
│   ├── financeiro.php    # Controle financeiro e relatório mensal
│   └── mensagens.php     # Mensagens recebidas pelo site
└── Dockerfile
```
