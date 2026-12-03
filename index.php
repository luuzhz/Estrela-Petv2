<?php
require_once __DIR__ . '/conexao.php';

$mensagem_sucesso = '';
$mensagem_erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = isset($_GET['ajax']) && $_GET['ajax'] === '1';
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $assunto = trim($_POST['assunto'] ?? '');
    $mensagem = trim($_POST['mensagem'] ?? '');

    if ($nome === '' || $email === '' || $telefone === '' || $assunto === '' || $mensagem === '') {
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(['ok' => false, 'mensagem' => 'Preencha todos os campos obrigatórios.']);
            exit;
        }
        $mensagem_erro = 'Preencha todos os campos obrigatórios.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO mensagens_contato (nome, email, telefone, assunto, mensagem) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$nome, $email, $telefone, $assunto, $mensagem]);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['ok' => true, 'mensagem' => 'Mensagem enviada! Nossa equipe entrará em contato em breve.']);
                exit;
            }
            $mensagem_sucesso = 'Mensagem enviada! Nossa equipe entrará em contato em breve.';
        } catch (Throwable $e) {
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(500);
                echo json_encode(['ok' => false, 'mensagem' => 'Erro ao salvar mensagem. Tente novamente.']);
                exit;
            }
            $mensagem_erro = 'Erro ao enviar mensagem. Tente novamente.';
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Estrela Pet — Clínica Veterinária em Cajamar</title>
    <link rel="stylesheet" href="css/landing.css" />
  </head>
  <body>
    <main>
      <!-- Cabeçalho -->
      <header class="site-header">
        <div class="shell header-inner">
          <a href="#inicio" class="logo" aria-label="Estrela Pet — início">
            <span class="logo-mark">
              <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5-4.8-4.6 6.6-.9L12 2.5Z" />
              </svg>
            </span>
            <span>
              <strong>Estrela Pet</strong>
              <small>Clínica Veterinária</small>
            </span>
          </a>

          <nav class="nav" id="main-nav" aria-label="Navegação principal">
            <a href="#inicio">Início</a>
            <a href="#sobre">Sobre Nós</a>
            <a href="#servicos">Serviços</a>
            <a href="#galeria">Galeria</a>
            <a href="#produtos">Produtos</a>
            <a href="#depoimentos">Depoimentos</a>
            <a href="#contato">Contato</a>
            <a href="sistema/login.php" class="mobile-login">Login Sistema</a>
            <a href="#contato" class="mobile-appointment">Agendar consulta</a>
          </nav>

          <div class="header-actions">
            <a class="btn btn-primary btn-small" href="#contato">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2" />
                <path d="M8 3v4m8-4v4M3 10h18m-13 4h2m4 0h2m-8 4h2m4 0h2" />
              </svg>
              Agendar Consulta
            </a>
            <a class="login" href="sistema/login.php">Login Sistema</a>
          </div>

          <button class="menu-toggle" id="menu-toggle" aria-label="Abrir menu" aria-expanded="false">
            <svg id="icon-menu" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
            <svg id="icon-close" hidden width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="m6 6 12 12M18 6 6 18" />
            </svg>
          </button>
        </div>
      </header>

      <!-- Hero / Início -->
      <section id="inicio" class="hero">
        <div class="hero-shape"></div>
        <div class="shell hero-grid"> 
          <div class="hero-copy">
            <span class="eyebrow">
              <span class="dot"></span> Inauguração em Cajamar — SP
            </span>
            <h1>Guiando o Cuidado com Brilho e Carinho<span>.</span></h1>
            <h2>Cuidado completo para o seu pet em Cajamar</h2>
            <p>
              Uma nova clínica veterinária feita para acolher, cuidar e celebrar o vínculo mais
              bonito que existe.
            </p>
            <div class="hero-actions">
              <a class="btn btn-primary" href="#contato">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="5" width="18" height="16" rx="2" />
                  <path d="M8 3v4m8-4v4M3 10h18m-13 4h2m4 0h2m-8 4h2m4 0h2" />
                </svg>
                Agende uma Consulta
              </a>
              <a class="text-link" href="#servicos">
                Conheça nossos serviços
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </div>
            <div class="trust-row">
              <span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20.8 5.8a5.4 5.4 0 0 0-7.7 0L12 7l-1.1-1.2a5.4 5.4 0 0 0-7.7 7.7L12 22l8.8-8.5a5.4 5.4 0 0 0 0-7.7Z" />
                </svg>
                Atendimento com carinho
              </span>
              <span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z" />
                  <path d="m9 12 2 2 4-4" />
                </svg>
                Equipe especializada
              </span>
            </div>
          </div>

          <div class="hero-visual">
            <div class="hero-photo">
              <img
                src="https://images.unsplash.com/photo-1644675272883-0c4d582528d8?auto=format&fit=crop&w=1400&q=85"
                alt="Veterinário cuidando de um cachorro durante consulta"
              />
            </div>

            <div class="float-card float-top">
              <span>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20.8 5.8a5.4 5.4 0 0 0-7.7 0L12 7l-1.1-1.2a5.4 5.4 0 0 0-7.7 7.7L12 22l8.8-8.5a5.4 5.4 0 0 0 0-7.7Z" />
                </svg>
              </span>
              <div>
                <strong>Cuidado integral</strong>
                <small>Do focinho ao rabinho</small>
              </div>
            </div>

            <div class="float-card float-bottom">
              <span>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z" />
                  <path d="m9 12 2 2 4-4" />
                </svg>
              </span>
              <div>
                <strong>Ambiente seguro</strong>
                <small>Conforto para o seu pet</small>
              </div>
            </div>

            <span class="star-decor">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5-4.8-4.6 6.6-.9L12 2.5Z" />
              </svg>
            </span>
          </div>
        </div>
      </section>

      <!-- Sobre Nós -->
      <section id="sobre" class="section about">
        <div class="shell">
          <div class="about-grid">
            <div class="about-photo-wrap">
              <img
                src="https://images.unsplash.com/photo-1705220842693-c9dda9467db3?auto=format&fit=crop&w=1200&q=85"
                alt="Ambiente interno acolhedor da clínica"
              />
              <div class="experience">
                <strong>2026</strong>
                <span>Um novo jeito<br />de cuidar chegou</span>
              </div>
            </div>

            <div class="about-copy">
              <div class="section-heading">
                <span>Quem somos</span>
                <h2>Uma clínica criada por amor aos animais</h2>
              </div>
              <p>
                A Estrela Pet nasceu do sonho de oferecer a Cajamar um atendimento veterinário
                completo, humano e próximo. Unimos estrutura moderna, conhecimento e uma equipe que
                entende que cada pet é único.
              </p>
              <p>
                Aqui, tutores encontram apoio, transparência e tranquilidade em todos os momentos —
                da prevenção aos cuidados mais delicados.
              </p>
              <a href="#contato" class="text-link">
                Venha nos conhecer
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </div>
          </div>

          <div class="values-grid">
            <article class="value-card">
              <span class="icon-box">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20.8 5.8a5.4 5.4 0 0 0-7.7 0L12 7l-1.1-1.2a5.4 5.4 0 0 0-7.7 7.7L12 22l8.8-8.5a5.4 5.4 0 0 0 0-7.7Z" />
                </svg>
              </span>
              <div>
                <h3>Missão</h3>
                <p>Cuidar da saúde e do bem-estar dos pets com excelência, carinho e respeito.</p>
              </div>
            </article>

            <article class="value-card">
              <span class="icon-box">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z" />
                  <circle cx="12" cy="12" r="2.5" />
                </svg>
              </span>
              <div>
                <h3>Visão</h3>
                <p>Ser referência em cuidado veterinário acolhedor e confiável em toda a região.</p>
              </div>
            </article>

            <article class="value-card">
              <span class="icon-box">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z" />
                  <path d="m9 12 2 2 4-4" />
                </svg>
              </span>
              <div>
                <h3>Valores</h3>
                <p>Amor, ética, transparência, inovação e compromisso em cada atendimento.</p>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- Serviços -->
      <section id="servicos" class="section services">
        <div class="shell">
          <div class="section-heading">
            <span>Cuidado em cada detalhe</span>
            <h2>Nossos Serviços Veterinários</h2>
            <p>
              Tudo o que seu melhor amigo precisa, em um só lugar e com uma equipe preparada para
              acolher.
            </p>
          </div>

          <div class="services-grid">
            <article class="service-card">
              <span class="service-number">01</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M6 3v5a4 4 0 0 0 8 0V3M4 3h4m4 0h4m-6 9v2a5 5 0 0 0 10 0v-1" />
                  <circle cx="20" cy="11" r="2" />
                </svg>
              </span>
              <h3>Consultas</h3>
              <p>Atendimento clínico cuidadoso e personalizado para cada fase da vida.</p>
              <a href="#contato" aria-label="Saiba mais sobre Consultas">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>

            <article class="service-card">
              <span class="service-number">02</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="m18 2 4 4M17 7l2-2M5 19l-2 2m4-4-3-3 10-10 6 6-10 10-3-3Zm3-7 4 4" />
                </svg>
              </span>
              <h3>Vacinação</h3>
              <p>Protocolos seguros e completos para manter seu pet sempre protegido.</p>
              <a href="#contato" aria-label="Saiba mais sobre Vacinação">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>

            <article class="service-card">
              <span class="service-number">03</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9 3h6m-5 0v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3" />
                  <path d="M7 15h10" />
                </svg>
              </span>
              <h3>Exames</h3>
              <p>Diagnósticos precisos com exames laboratoriais e de imagem.</p>
              <a href="#contato" aria-label="Saiba mais sobre Exames">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>

            <article class="service-card">
              <span class="service-number">04</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3Z" />
                </svg>
              </span>
              <h3>Cirurgias</h3>
              <p>Centro cirúrgico equipado e acompanhamento em todas as etapas.</p>
              <a href="#contato" aria-label="Saiba mais sobre Cirurgias">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>

            <article class="service-card">
              <span class="service-number">05</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="9" />
                  <path d="m8 12 2.5 2.5L16 9" />
                </svg>
              </span>
              <h3>Check-up Preventivo</h3>
              <p>Prevenção e acompanhamento para uma vida mais longa e saudável.</p>
              <a href="#contato" aria-label="Saiba mais sobre Check-up Preventivo">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>

            <article class="service-card">
              <span class="service-number">06</span>
              <span class="icon-box large">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M12 2 9.6 8.5 3 9l5 4.3L6.5 20 12 16.4 17.5 20 16 13.3 21 9l-6.6-.5L12 2Z" />
                </svg>
              </span>
              <h3>Especialidades</h3>
              <p>Profissionais parceiros em diferentes áreas da medicina veterinária.</p>
              <a href="#contato" aria-label="Saiba mais sobre Especialidades">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M5 12h14m-5-5 5 5-5 5" />
                </svg>
              </a>
            </article>
          </div>

          <div class="emergency">
            <div>
              <span>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.4 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c1 .3 1.9.6 2.9.7a2 2 0 0 1 1.6 1.9Z" />
                </svg>
              </span>
              <div>
                <strong>Seu pet precisa de atendimento?</strong>
                <small>Fale com a nossa equipe e tire suas dúvidas.</small>
              </div>
            </div>
            <a class="btn btn-light" href="tel:+551144443333">Ligar agora</a>
          </div>
        </div>
      </section>

      <!-- Galeria -->
      <section id="galeria" class="section gallery">
        <div class="shell">
          <div class="section-heading">
            <span>Nosso espaço</span>
            <h2>Pensado para eles. Feito para você.</h2>
            <p>Conheça um pouco do ambiente que preparamos para receber sua família.</p>
          </div>

          <div class="gallery-grid">
            <figure class="gallery-tall">
              <img
                src="https://images.unsplash.com/photo-1630438994394-3deff7a591bf?auto=format&fit=crop&w=900&q=85"
                alt="Cachorro atendido pela clínica"
              />
            </figure>
            <figure>
              <img
                src="https://images.unsplash.com/photo-1665231795856-769fb08a90bc?auto=format&fit=crop&w=900&q=85"
                alt="Consultório da clínica veterinária"
              />
            </figure>
            <figure>
              <img
                src="https://images.unsplash.com/photo-1710322928695-c7fb49886cb1?q=80&w=1170&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D"
                alt="Gato recebendo cuidados"
              />
            </figure>
            <figure class="gallery-tall">
              <img
                src="https://images.unsplash.com/photo-1599443015574-be5fe8a05783?q=80&w=1470&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D"
                alt="Veterinário durante atendimento de um cão"
              />
            </figure>
                        <figure class="gallery-tall">
              <img
                src="https://images.unsplash.com/photo-1644675443401-ea4c14bad0e6?auto=format&fit=crop&w=900&q=85"
                alt="Veterinário durante atendimento de um cão"
              />
            </figure>
          </div>
        </div>
      </section>

      <!-- Produtos -->
      <section id="produtos" class="section products">
        <div class="shell">
          <div class="heading-row">
            <div class="section-heading">
              <span>Pet shop</span>
              <h2>Carinho também está nos detalhes</h2>
            </div>
            <p>
              Uma seleção de produtos essenciais para deixar a rotina do seu pet ainda mais feliz e
              saudável.
            </p>
          </div>

          <div class="product-grid">
            <article class="product-card">
              <div class="product-image">
                <img
                  src="racao.jpeg"
                  alt="Rações"
                />
              </div>
              <div class="product-body">
                <h3>Rações</h3>
                <p>Nutrição de qualidade para todas as idades e necessidades.</p>
                <a href="#contato">
                  Saiba mais
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5" />
                  </svg>
                </a>
              </div>
            </article>

            <article class="product-card">
              <div class="product-image">
                <img
                  src="acessorio.jpeg"
                  alt="Acessórios"
                />
              </div>
              <div class="product-body">
                <h3>Acessórios</h3>
                <p>Conforto, estilo e praticidade para os melhores passeios.</p>
                <a href="#contato">
                  Saiba mais
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5" />
                  </svg>
                </a>
              </div>
            </article>

            <article class="product-card">
              <div class="product-image">
                <img
                  src="brinquedo.jpeg"
                  alt="Brinquedos"
                />
              </div>
              <div class="product-body">
                <h3>Brinquedos</h3>
                <p>Diversão que estimula o corpo, a mente e fortalece vínculos.</p>
                <a href="#contato">
                  Saiba mais
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5" />
                  </svg>
                </a>
              </div>
            </article>

            <article class="product-card">
              <div class="product-image">
                <img
                  src="https://images.unsplash.com/photo-1516453734593-8d198ae84bcf?auto=format&fit=crop&w=800&q=85"
                  alt="Higiene"
                />
              </div>
              <div class="product-body">
                <h3>Higiene</h3>
                <p>Cuidados essenciais para deixar seu amigo sempre saudável.</p>
                <a href="#contato">
                  Saiba mais
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14m-5-5 5 5-5 5" />
                  </svg>
                </a>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- Depoimentos -->
      <section id="depoimentos" class="section testimonials">
        <div class="shell">
          <div class="section-heading">
            <span>Histórias que aquecem</span>
            <h2>Quem ama, recomenda</h2>
            <p>O carinho de quem já confiou o seu melhor amigo aos nossos cuidados.</p>
          </div>

          <div class="testimonial-grid">
            <article class="testimonial-card">
              <div class="quote">“</div>
              <div class="stars" aria-label="5 estrelas">★★★★★</div>
              <p>
                “O atendimento foi incrível desde a recepção. O Bento ficou super tranquilo e
                recebemos todas as orientações com muito carinho.”
              </p>
              <div class="author">
                <span>MA</span>
                <div>
                  <strong>Mariana Alves</strong>
                  <small>Tutora do Bento</small>
                </div>
              </div>
            </article>

            <article class="testimonial-card featured">
              <div class="quote">“</div>
              <div class="stars" aria-label="5 estrelas">★★★★★</div>
              <p>
                “Finalmente uma clínica completa e acolhedora em Cajamar. A equipe transmite muita
                segurança e realmente ama o que faz.”
              </p>
              <div class="author">
                <span>RM</span>
                <div>
                  <strong>Rafael Moreira</strong>
                  <small>Tutor da Luna</small>
                </div>
              </div>
            </article>

            <article class="testimonial-card">
              <div class="quote">“</div>
              <div class="stars" aria-label="5 estrelas">★★★★★</div>
              <p>
                “Levei o Thor para o check-up e fiquei encantada com o cuidado em cada detalhe. Já
                virou a clínica de confiança da família.”
              </p>
              <div class="author">
                <span>CS</span>
                <div>
                  <strong>Camila Santos</strong>
                  <small>Tutora do Thor</small>
                </div>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- Contato -->
      <section id="contato" class="section contact">
        <div class="shell contact-grid">
          <div class="contact-info">
            <div class="section-heading">
              <span>Fale com a gente</span>
              <h2>Estamos prontos para receber você</h2>
            </div>
            <p>
              Agende uma consulta, tire suas dúvidas ou venha conhecer nosso espaço. Será um prazer
              cuidar do seu melhor amigo.
            </p>

            <div class="contact-list">
              <a href="https://maps.google.com/?q=Cajamar+SP" target="_blank" rel="noreferrer">
                <span>
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                    <circle cx="12" cy="10" r="2.5" />
                  </svg>
                </span>
                <div>
                  <small>Endereço</small>
                  <strong>Av. Tenente Marques, 820<br />Polvilho, Cajamar — SP</strong>
                </div>
              </a>

              <a href="tel:+551144443333">
                <span>
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.4 2.1L8.1 10a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c1 .3 1.9.6 2.9.7a2 2 0 0 1 1.6 1.9Z" />
                  </svg>
                </span>
                <div>
                  <small>Telefone &amp; WhatsApp</small>
                  <strong>(11) 4444-3333</strong>
                </div>
              </a>

              <a href="mailto:oi@estrelapetcajamar.com.br">
                <span>
                  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="4" width="20" height="16" rx="2" />
                    <path d="m22 6-10 7L2 6" />
                  </svg>
                </span>
                <div>
                  <small>E-mail</small>
                  <strong>oi@estrelapetcajamar.com.br</strong>
                </div>
              </a>
            </div>

            <div class="social-row">
              <span>Siga a Estrela Pet</span>
              <a href="#contato" aria-label="Instagram">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="18" height="18" rx="5" />
                  <circle cx="12" cy="12" r="4" />
                  <circle cx="17.5" cy="6.5" r=".7" fill="currentColor" />
                </svg>
              </a>
              <a href="#contato" aria-label="Facebook">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 22v-9h3l.5-4H14V7c0-1.2.4-2 2-2h2V1.3c-.4-.1-1.7-.3-3-.3-3 0-5 1.8-5 5v3H7v4h3v9h4Z" />
                </svg>
              </a>
            </div>
          </div>

          <form class="contact-form" id="contact-form" action="index.php#contato" method="post">
            <div class="form-heading">
              <h3>Envie uma mensagem</h3>
              <p>Responderemos o mais breve possível.</p>
            </div>

            <div class="form-row">
              <label>
                Nome
                <input name="nome" required placeholder="Seu nome completo" />
              </label>
              <label>
                E-mail
                <input type="email" name="email" required placeholder="seu@email.com" />
              </label>
            </div>

            <div class="form-row">
              <label>
                Telefone
                <input type="tel" name="telefone" required placeholder="(11) 99999-9999" />
              </label>
              <label>
                Assunto
                <select name="assunto" required>
                  <option value="" disabled selected>Selecione</option>
                  <option>Agendar consulta</option>
                  <option>Serviços</option>
                  <option>Produtos</option>
                  <option>Outros</option>
                </select>
              </label>
            </div>

            <label>
              Mensagem
              <textarea name="mensagem" rows="4" required placeholder="Como podemos ajudar?"></textarea>
            </label>

            <button class="btn btn-primary" type="submit">
              Enviar Mensagem
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14m-5-5 5 5-5 5" />
              </svg>
            </button>

            <p class="success" id="form-success" role="status" <?= ($mensagem_sucesso !== '' || $mensagem_erro !== '') ? '' : 'hidden' ?>>
              <?= $mensagem_erro !== '' ? e($mensagem_erro) : ($mensagem_sucesso !== '' ? e($mensagem_sucesso) : 'Mensagem enviada! Nossa equipe entrará em contato em breve.') ?>
            </p>
          </form>
        </div>
      </section>

      <!-- Rodapé -->
      <footer>
        <div class="shell footer-grid">
          <div class="footer-brand">
            <a href="#inicio" class="logo" aria-label="Estrela Pet — início">
              <span class="logo-mark">
                <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.5 14.9 8.6l6.6.9-4.8 4.6 1.2 6.5L12 17.5 6.1 20.6l1.2-6.5-4.8-4.6 6.6-.9L12 2.5Z" />
              </svg>
              </span>
              <span>
                <strong class="text-white">Estrela Pet</strong>
                <small class="text-white-60">Clínica Veterinária</small>
              </span>
            </a>

            <p>Guiando o cuidado com brilho e carinho com cuidado, confiança e muito carinho.</p>

            <div class="footer-social">
              <a href="#contato" aria-label="Instagram">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="3" y="3" width="18" height="18" rx="5" />
                  <circle cx="12" cy="12" r="4" />
                  <circle cx="17.5" cy="6.5" r=".7" fill="currentColor" />
                </svg>
              </a>
              <a href="#contato" aria-label="Facebook">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M14 22v-9h3l.5-4H14V7c0-1.2.4-2 2-2h2V1.3c-.4-.1-1.7-.3-3-.3-3 0-5 1.8-5 5v3H7v4h3v9h4Z" />
                </svg>
              </a>
            </div>
          </div>

          <div>
            <h4>Links rápidos</h4>
            <a href="#inicio">Início</a>
            <a href="#sobre">Sobre Nós</a>
            <a href="#servicos">Serviços</a>
            <a href="#galeria">Galeria</a>
          </div>

          <div>
            <h4>Atendimento</h4>
            <a href="#servicos">Serviços</a>
            <a href="#produtos">Produtos</a>
            <a href="#depoimentos">Depoimentos</a>
            <a href="sistema/login.php">Acesso Administrativo</a>
          </div>

          <div>
            <h4>Onde estamos</h4>
            <p>Av. Tenente Marques, 820<br />Polvilho, Cajamar — SP</p>
            <p>Seg a Sex: 8h às 19h<br />Sábados: 8h às 14h</p>
          </div>
        </div>

        <div class="shell footer-bottom">
          <span>© 2026 Estrela Pet. Todos os direitos reservados.</span>
          <span>Feito com carinho em Cajamar — SP</span>
        </div>
      </footer>
    </main>

    <script>
      const menuToggle = document.getElementById("menu-toggle");
      const mainNav = document.getElementById("main-nav");
      const iconMenu = document.getElementById("icon-menu");
      const iconClose = document.getElementById("icon-close");

      function setMenuState(open) {
        mainNav.classList.toggle("open", open);
        menuToggle.setAttribute("aria-expanded", String(open));
        menuToggle.setAttribute("aria-label", open ? "Fechar menu" : "Abrir menu");
        iconMenu.hidden = open;
        iconClose.hidden = !open;
      }

      menuToggle.addEventListener("click", () => {
        setMenuState(!mainNav.classList.contains("open"));
      });

      mainNav.querySelectorAll("a").forEach((link) => {
        link.addEventListener("click", () => setMenuState(false));
      });

      const contactForm = document.getElementById("contact-form");
      const formSuccess = document.getElementById("form-success");

      contactForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const formData = new FormData(contactForm);
        try {
          const response = await fetch("index.php?ajax=1", {
            method: "POST",
            body: formData,
          });
          const data = await response.json();
          formSuccess.textContent = data.mensagem;
          formSuccess.hidden = false;
          if (data.ok) {
            contactForm.reset();
          }
        } catch (err) {
          formSuccess.textContent = "Erro de conexão. Tente novamente.";
          formSuccess.hidden = false;
        }
      });
    </script>
  </body>
</html>
