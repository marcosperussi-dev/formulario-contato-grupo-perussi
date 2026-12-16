<?php
/**
 * Plugin Name:       Formulário de Contato Grupo Perussi
 * Plugin URI:        https://grupoperussi.cloud
 * Description:       Construtor de formulários de contato: crie os campos no painel, defina remetente, vários e-mails e números de WhatsApp que recebem cada envio, com ou sem anexo. O envio fica registrado no painel, vai por e-mail e por WhatsApp — não tem como perder a mensagem.
 * Version:           1.1.1
 * Author:            Marcos Perussi
 * Author URI:        https://grupoperussi.cloud
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       formulario-contato-grupo-perussi
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FCGP_VERSION', '1.1.1');
define('FCGP_DIR', plugin_dir_path(__FILE__));
define('FCGP_URL', plugin_dir_url(__FILE__));

/* -------------------------------------------------------------------------
 * Tabelas
 * ---------------------------------------------------------------------- */
function fcgp_tabela_formularios() {
    global $wpdb;
    return $wpdb->prefix . 'fcgp_formularios';
}
function fcgp_tabela_envios() {
    global $wpdb;
    return $wpdb->prefix . 'fcgp_envios';
}

function fcgp_criar_tabelas() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    $formularios = fcgp_tabela_formularios();
    $envios = fcgp_tabela_envios();

    dbDelta("CREATE TABLE $formularios (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(100) NOT NULL DEFAULT '',
        titulo VARCHAR(190) NOT NULL DEFAULT '',
        campos LONGTEXT NULL,
        remetente_nome VARCHAR(190) NOT NULL DEFAULT '',
        remetente_email VARCHAR(190) NOT NULL DEFAULT '',
        destinatarios TEXT NULL,
        cc TEXT NULL,
        bcc TEXT NULL,
        whatsapp_numeros TEXT NULL,
        assunto_email VARCHAR(255) NOT NULL DEFAULT '',
        mensagem_sucesso TEXT NULL,
        texto_botao VARCHAR(100) NOT NULL DEFAULT 'Enviar',
        anexo_ativo TINYINT(1) NOT NULL DEFAULT 0,
        anexo_max_mb INT NOT NULL DEFAULT 5,
        anexo_extensoes VARCHAR(255) NOT NULL DEFAULT 'pdf,jpg,jpeg,png,doc,docx',
        criado_em DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
        atualizado_em DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY  (id),
        KEY slug (slug)
    ) $charset;");

    dbDelta("CREATE TABLE $envios (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        formulario_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
        formulario_titulo VARCHAR(190) NOT NULL DEFAULT '',
        dados LONGTEXT NULL,
        anexo_url VARCHAR(500) NOT NULL DEFAULT '',
        anexo_path VARCHAR(500) NOT NULL DEFAULT '',
        anexo_nome VARCHAR(255) NOT NULL DEFAULT '',
        status_email VARCHAR(255) NOT NULL DEFAULT '',
        status_whatsapp TEXT NULL,
        ip VARCHAR(64) NOT NULL DEFAULT '',
        user_agent VARCHAR(500) NOT NULL DEFAULT '',
        criado_em DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
        PRIMARY KEY  (id),
        KEY formulario_id (formulario_id),
        KEY criado_em (criado_em)
    ) $charset;");
}

function fcgp_campos_exemplo() {
    return array(
        array('rotulo' => 'Nome', 'nome' => 'nome', 'tipo' => 'text', 'obrigatorio' => 1, 'placeholder' => 'Seu nome', 'opcoes' => ''),
        array('rotulo' => 'E-mail', 'nome' => 'email', 'tipo' => 'email', 'obrigatorio' => 1, 'placeholder' => 'voce@exemplo.com', 'opcoes' => ''),
        array('rotulo' => 'WhatsApp', 'nome' => 'whatsapp', 'tipo' => 'tel', 'obrigatorio' => 0, 'placeholder' => '(17) 99999-9999', 'opcoes' => ''),
        array('rotulo' => 'Assunto', 'nome' => 'assunto', 'tipo' => 'text', 'obrigatorio' => 0, 'placeholder' => '', 'opcoes' => ''),
        array('rotulo' => 'Mensagem', 'nome' => 'mensagem', 'tipo' => 'textarea', 'obrigatorio' => 1, 'placeholder' => 'Como podemos ajudar?', 'opcoes' => ''),
        array('rotulo' => 'Concordo com o uso dos meus dados para retorno do contato, conforme a LGPD.', 'nome' => 'consentimento', 'tipo' => 'consent', 'obrigatorio' => 1, 'placeholder' => '', 'opcoes' => ''),
    );
}

function fcgp_ativar() {
    fcgp_criar_tabelas();
    global $wpdb;
    $total = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . fcgp_tabela_formularios());
    if ($total === 0) {
        $admin_email = get_option('admin_email');
        $wpdb->insert(fcgp_tabela_formularios(), array(
            'slug' => 'contato',
            'titulo' => 'Contato',
            'campos' => wp_json_encode(fcgp_campos_exemplo()),
            'remetente_nome' => get_bloginfo('name'),
            'remetente_email' => $admin_email,
            'destinatarios' => $admin_email,
            'cc' => '',
            'bcc' => '',
            'whatsapp_numeros' => '',
            'assunto_email' => '[{formulario}] Novo contato de {nome}',
            'mensagem_sucesso' => 'Mensagem enviada com sucesso! Obrigado pelo contato, retornaremos em breve.',
            'texto_botao' => 'Enviar mensagem',
            'anexo_ativo' => 0,
            'anexo_max_mb' => 5,
            'anexo_extensoes' => 'pdf,jpg,jpeg,png,doc,docx',
            'criado_em' => current_time('mysql'),
            'atualizado_em' => current_time('mysql'),
        ));
    }
    if (!get_option('fcgp_configuracoes')) {
        update_option('fcgp_configuracoes', fcgp_configuracoes_padrao());
    }
}
register_activation_hook(__FILE__, 'fcgp_ativar');
// Ao desativar, os dados são mantidos de propósito (formulários e envios).

add_action('plugins_loaded', function () {
    load_plugin_textdomain('formulario-contato-grupo-perussi', false, dirname(plugin_basename(__FILE__)) . '/languages');
    // Garante as tabelas em atualizações do plugin.
    if (get_option('fcgp_versao_tabelas') !== FCGP_VERSION) {
        fcgp_criar_tabelas();
        update_option('fcgp_versao_tabelas', FCGP_VERSION);
    }
});

/* -------------------------------------------------------------------------
 * Configurações (WhatsApp API)
 * ---------------------------------------------------------------------- */
function fcgp_configuracoes_padrao() {
    return array(
        'whatsapp_ativo' => 1,
        'whatsapp_url' => 'https://atendimento.grupoperussi.cloud/backend/api/messages/send',
        'whatsapp_token' => '',
        'whatsapp_fila' => '',
    );
}
function fcgp_configuracoes() {
    $salvas = get_option('fcgp_configuracoes', array());
    if (!is_array($salvas)) {
        $salvas = array();
    }
    return array_merge(fcgp_configuracoes_padrao(), $salvas);
}

/* -------------------------------------------------------------------------
 * Utilidades
 * ---------------------------------------------------------------------- */
function fcgp_tipos_campo() {
    return array(
        'text' => 'Texto curto',
        'email' => 'E-mail',
        'tel' => 'Telefone / WhatsApp',
        'textarea' => 'Texto longo (mensagem)',
        'select' => 'Lista suspensa (select)',
        'radio' => 'Escolha única (radio)',
        'checkbox' => 'Escolha múltipla (checkbox)',
        'number' => 'Número',
        'date' => 'Data',
        'url' => 'URL / site',
        'arquivo' => 'Arquivo (anexo)',
        'consent' => 'Aceite LGPD (checkbox obrigatório)',
    );
}

function fcgp_lista_emails($texto) {
    $partes = preg_split('/[\r\n,;]+/', (string) $texto);
    $emails = array();
    foreach ($partes as $parte) {
        $email = sanitize_email(trim($parte));
        if ($email && is_email($email)) {
            $emails[] = $email;
        }
    }
    return array_values(array_unique($emails));
}

function fcgp_lista_numeros($texto) {
    $partes = preg_split('/[\r\n,;]+/', (string) $texto);
    $numeros = array();
    foreach ($partes as $parte) {
        $numero = fcgp_normalizar_numero($parte);
        if ($numero !== '') {
            $numeros[] = $numero;
        }
    }
    return array_values(array_unique($numeros));
}

function fcgp_normalizar_numero($numero) {
    $digitos = preg_replace('/\D+/', '', (string) $numero);
    if ($digitos === '') {
        return '';
    }
    // Prefixo internacional 00 e zeros à esquerda (0 + DDD).
    if (strpos($digitos, '00') === 0) {
        $digitos = substr($digitos, 2);
    }
    $digitos = ltrim($digitos, '0');
    // Código do país 55 duplicado (copiar/colar do histórico do telefone):
    // 55 55 17 99999-9999 (15 dígitos) vira 55 17 99999-9999 (13) e o
    // fixo 55 55 17 3333-3333 (14) vira 55 17 3333-3333 (12). Só remove
    // acima de 13 dígitos (ou 14 no fixo), para não quebrar número
    // legítimo com DDD 55 (55 país + 55 DDD + 9 dígitos = 13).
    while (strlen($digitos) > 13 && strpos($digitos, '5555') === 0) {
        $digitos = substr($digitos, 2);
    }
    if (strlen($digitos) === 14 && strpos($digitos, '5555') === 0) {
        $digitos = substr($digitos, 2);
    }
    // Número brasileiro sem código do país: 10 ou 11 dígitos (DDD + número).
    if (strlen($digitos) === 10 || strlen($digitos) === 11) {
        $digitos = '55' . $digitos;
    }
    if (strlen($digitos) < 12 || strlen($digitos) > 15) {
        return '';
    }
    return $digitos;
}

// Formata número brasileiro normalizado como (DDD) 99999-9999 para
// exibição no painel, no e-mail e no resumo do WhatsApp. Devolve ''
// se não for um número brasileiro reconhecível.
function fcgp_formatar_numero($numero) {
    $digitos = fcgp_normalizar_numero($numero);
    if (!preg_match('/^55([1-9][0-9])(9\d{8}|\d{8})$/', $digitos, $m)) {
        return '';
    }
    $local = $m[2];
    $corte = strlen($local) === 9 ? 5 : 4;
    return '(' . $m[1] . ') ' . substr($local, 0, $corte) . '-' . substr($local, $corte);
}

function fcgp_buscar_formulario($id_ou_slug) {
    global $wpdb;
    if (is_numeric($id_ou_slug)) {
        $form = $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . fcgp_tabela_formularios() . ' WHERE id = %d',
            (int) $id_ou_slug
        ));
    } else {
        $form = $wpdb->get_row($wpdb->prepare(
            'SELECT * FROM ' . fcgp_tabela_formularios() . ' WHERE slug = %s',
            sanitize_title($id_ou_slug)
        ));
    }
    if ($form) {
        $campos = json_decode($form->campos, true);
        $form->campos_array = is_array($campos) ? $campos : array();
    }
    return $form;
}

function fcgp_sanitizar_campos($brutos) {
    $tipos = fcgp_tipos_campo();
    $campos = array();
    $nomes_usados = array();
    if (!is_array($brutos)) {
        return $campos;
    }
    foreach ($brutos as $bruto) {
        if (!is_array($bruto)) {
            continue;
        }
        $rotulo = isset($bruto['rotulo']) ? sanitize_text_field(wp_unslash($bruto['rotulo'])) : '';
        if ($rotulo === '') {
            continue;
        }
        $tipo = isset($bruto['tipo']) ? sanitize_key(wp_unslash($bruto['tipo'])) : 'text';
        if (!isset($tipos[$tipo])) {
            $tipo = 'text';
        }
        $nome = isset($bruto['nome']) ? sanitize_key(wp_unslash($bruto['nome'])) : '';
        if ($nome === '') {
            $nome = sanitize_key(remove_accents($rotulo));
        }
        $nome = str_replace('-', '_', $nome);
        if ($nome === '' || in_array($nome, array('fcgp_form_id', 'fcgp_nonce', 'fcgp_website', 'action', 'anexo'), true)) {
            $nome = 'campo';
        }
        $base = $nome;
        $i = 2;
        while (isset($nomes_usados[$nome])) {
            $nome = $base . '_' . $i;
            $i++;
        }
        $nomes_usados[$nome] = true;
        $campos[] = array(
            'rotulo' => $rotulo,
            'nome' => $nome,
            'tipo' => $tipo,
            'obrigatorio' => !empty($bruto['obrigatorio']) ? 1 : 0,
            'placeholder' => isset($bruto['placeholder']) ? sanitize_text_field(wp_unslash($bruto['placeholder'])) : '',
            'opcoes' => isset($bruto['opcoes']) ? sanitize_textarea_field(wp_unslash($bruto['opcoes'])) : '',
        );
    }
    return $campos;
}

function fcgp_opcoes_campo($campo) {
    $opcoes = array();
    foreach (preg_split('/\r\n|\r|\n/', (string) $campo['opcoes']) as $linha) {
        $linha = trim($linha);
        if ($linha !== '') {
            $opcoes[] = $linha;
        }
    }
    return $opcoes;
}

/* -------------------------------------------------------------------------
 * Admin: menu
 * ---------------------------------------------------------------------- */
add_action('admin_menu', function () {
    add_menu_page(
        'Formulários de Contato',
        'Formulários de Contato',
        'manage_options',
        'fcgp-formularios',
        'fcgp_pagina_formularios',
        'dashicons-email-alt',
        26
    );
    add_submenu_page('fcgp-formularios', 'Formulários', 'Formulários', 'manage_options', 'fcgp-formularios', 'fcgp_pagina_formularios');
    add_submenu_page('fcgp-formularios', 'Envios Recebidos', 'Envios Recebidos', 'manage_options', 'fcgp-envios', 'fcgp_pagina_envios');
    add_submenu_page('fcgp-formularios', 'Configurações', 'Configurações', 'manage_options', 'fcgp-configuracoes', 'fcgp_pagina_configuracoes');
});

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos($hook, 'fcgp') === false) {
        return;
    }
    wp_enqueue_style('fcgp-admin', FCGP_URL . 'assets/admin.css', array(), FCGP_VERSION);
    wp_enqueue_script('fcgp-admin', FCGP_URL . 'assets/admin.js', array(), FCGP_VERSION, true);
    wp_localize_script('fcgp-admin', 'fcgpAdmin', array('tipos' => fcgp_tipos_campo()));
});

function fcgp_aviso_admin($mensagem, $tipo = 'success') {
    echo '<div class="notice notice-' . esc_attr($tipo) . ' is-dismissible"><p>' . esc_html($mensagem) . '</p></div>';
}

/* -------------------------------------------------------------------------
 * Admin: ações de formulários (salvar, excluir, duplicar)
 * ---------------------------------------------------------------------- */
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;

    // Salvar formulário.
    if (isset($_POST['fcgp_salvar_formulario'])) {
        check_admin_referer('fcgp_salvar_formulario');
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $titulo = isset($_POST['titulo']) ? sanitize_text_field(wp_unslash($_POST['titulo'])) : '';
        if ($titulo === '') {
            $titulo = 'Formulário sem título';
        }
        $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
        if ($slug === '') {
            $slug = sanitize_title($titulo);
        }
        // Slug único.
        $base_slug = $slug;
        $i = 2;
        while (true) {
            $existente = $wpdb->get_var($wpdb->prepare(
                'SELECT id FROM ' . fcgp_tabela_formularios() . ' WHERE slug = %s AND id <> %d',
                $slug, $id
            ));
            if (!$existente) {
                break;
            }
            $slug = $base_slug . '-' . $i;
            $i++;
        }
        $campos_brutos = isset($_POST['campos']) && is_array($_POST['campos']) ? wp_unslash($_POST['campos']) : array();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitizado em fcgp_sanitizar_campos().
        $campos = fcgp_sanitizar_campos($campos_brutos);
        $dados = array(
            'slug' => $slug,
            'titulo' => $titulo,
            'campos' => wp_json_encode($campos),
            'remetente_nome' => isset($_POST['remetente_nome']) ? sanitize_text_field(wp_unslash($_POST['remetente_nome'])) : '',
            'remetente_email' => isset($_POST['remetente_email']) ? sanitize_email(wp_unslash($_POST['remetente_email'])) : '',
            'destinatarios' => isset($_POST['destinatarios']) ? sanitize_textarea_field(wp_unslash($_POST['destinatarios'])) : '',
            'cc' => isset($_POST['cc']) ? sanitize_textarea_field(wp_unslash($_POST['cc'])) : '',
            'bcc' => isset($_POST['bcc']) ? sanitize_textarea_field(wp_unslash($_POST['bcc'])) : '',
            'whatsapp_numeros' => isset($_POST['whatsapp_numeros']) ? sanitize_textarea_field(wp_unslash($_POST['whatsapp_numeros'])) : '',
            'assunto_email' => isset($_POST['assunto_email']) ? sanitize_text_field(wp_unslash($_POST['assunto_email'])) : '',
            'mensagem_sucesso' => isset($_POST['mensagem_sucesso']) ? sanitize_textarea_field(wp_unslash($_POST['mensagem_sucesso'])) : '',
            'texto_botao' => isset($_POST['texto_botao']) && sanitize_text_field(wp_unslash($_POST['texto_botao'])) !== ''
                ? sanitize_text_field(wp_unslash($_POST['texto_botao'])) : 'Enviar',
            'anexo_ativo' => !empty($_POST['anexo_ativo']) ? 1 : 0,
            'anexo_max_mb' => isset($_POST['anexo_max_mb']) ? max(1, min(50, (int) $_POST['anexo_max_mb'])) : 5,
            'anexo_extensoes' => isset($_POST['anexo_extensoes'])
                ? preg_replace('/[^a-z0-9,]/', '', strtolower(sanitize_text_field(wp_unslash($_POST['anexo_extensoes']))))
                : 'pdf,jpg,jpeg,png,doc,docx',
            'atualizado_em' => current_time('mysql'),
        );
        if ($id > 0) {
            $wpdb->update(fcgp_tabela_formularios(), $dados, array('id' => $id));
        } else {
            $dados['criado_em'] = current_time('mysql');
            $wpdb->insert(fcgp_tabela_formularios(), $dados);
            $id = (int) $wpdb->insert_id;
        }
        wp_safe_redirect(admin_url('admin.php?page=fcgp-formularios&acao=editar&id=' . $id . '&salvo=1'));
        exit;
    }

    // Excluir / duplicar formulário.
    if (isset($_GET['fcgp_acao'], $_GET['id'], $_GET['_wpnonce'])) {
        $acao = sanitize_key(wp_unslash($_GET['fcgp_acao']));
        $id = (int) $_GET['id'];
        if ($acao === 'excluir_formulario' && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'fcgp_excluir_formulario_' . $id)) {
            $wpdb->delete(fcgp_tabela_formularios(), array('id' => $id));
            wp_safe_redirect(admin_url('admin.php?page=fcgp-formularios&excluido=1'));
            exit;
        }
        if ($acao === 'duplicar_formulario' && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'fcgp_duplicar_formulario_' . $id)) {
            $original = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . fcgp_tabela_formularios() . ' WHERE id = %d', $id), ARRAY_A);
            if ($original) {
                unset($original['id']);
                $original['titulo'] .= ' (cópia)';
                $original['slug'] = sanitize_title($original['titulo']) . '-' . wp_rand(100, 999);
                $original['criado_em'] = current_time('mysql');
                $original['atualizado_em'] = current_time('mysql');
                $wpdb->insert(fcgp_tabela_formularios(), $original);
                wp_safe_redirect(admin_url('admin.php?page=fcgp-formularios&acao=editar&id=' . (int) $wpdb->insert_id . '&duplicado=1'));
                exit;
            }
        }
        if ($acao === 'excluir_envio' && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'fcgp_excluir_envio_' . $id)) {
            $envio = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . fcgp_tabela_envios() . ' WHERE id = %d', $id));
            if ($envio && $envio->anexo_path && file_exists($envio->anexo_path)) {
                wp_delete_file($envio->anexo_path);
            }
            $wpdb->delete(fcgp_tabela_envios(), array('id' => $id));
            wp_safe_redirect(admin_url('admin.php?page=fcgp-envios&excluido=1'));
            exit;
        }
    }

    // Exportar envios em CSV.
    if (isset($_GET['fcgp_exportar_csv'], $_GET['_wpnonce'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'fcgp_exportar_csv')) {
        $envios = $wpdb->get_results('SELECT * FROM ' . fcgp_tabela_envios() . ' ORDER BY id DESC');
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=envios-formularios-' . gmdate('Y-m-d') . '.csv');
        $saida = fopen('php://output', 'w');
        fwrite($saida, "\xEF\xBB\xBF"); // BOM para o Excel abrir com acentos.
        fputcsv($saida, array('ID', 'Data', 'Formulário', 'Dados', 'Anexo', 'Status e-mail', 'Status WhatsApp', 'IP'), ';');
        foreach ($envios as $envio) {
            $dados = json_decode($envio->dados, true);
            $texto = '';
            if (is_array($dados)) {
                foreach ($dados as $item) {
                    $texto .= $item['rotulo'] . ': ' . $item['valor'] . ' | ';
                }
            }
            fputcsv($saida, array(
                $envio->id,
                $envio->criado_em,
                $envio->formulario_titulo,
                trim($texto, ' |'),
                $envio->anexo_url,
                $envio->status_email,
                $envio->status_whatsapp,
                $envio->ip,
            ), ';');
        }
        fclose($saida);
        exit;
    }

    // Salvar configurações do WhatsApp.
    if (isset($_POST['fcgp_salvar_configuracoes'])) {
        check_admin_referer('fcgp_salvar_configuracoes');
        $atuais = fcgp_configuracoes();
        $token = isset($_POST['whatsapp_token']) ? sanitize_text_field(wp_unslash($_POST['whatsapp_token'])) : '';
        $novas = array(
            'whatsapp_ativo' => !empty($_POST['whatsapp_ativo']) ? 1 : 0,
            'whatsapp_url' => isset($_POST['whatsapp_url']) ? esc_url_raw(wp_unslash($_POST['whatsapp_url'])) : $atuais['whatsapp_url'],
            // Campo em branco mantém o token já salvo.
            'whatsapp_token' => $token !== '' ? $token : $atuais['whatsapp_token'],
            'whatsapp_fila' => isset($_POST['whatsapp_fila']) ? preg_replace('/\D+/', '', sanitize_text_field(wp_unslash($_POST['whatsapp_fila']))) : '',
        );
        update_option('fcgp_configuracoes', $novas);
        wp_safe_redirect(admin_url('admin.php?page=fcgp-configuracoes&salvo=1'));
        exit;
    }
});

/* -------------------------------------------------------------------------
 * Admin: lista e edição de formulários
 * ---------------------------------------------------------------------- */
function fcgp_pagina_formularios() {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    $acao = isset($_GET['acao']) ? sanitize_key(wp_unslash($_GET['acao'])) : '';
    if ($acao === 'novo' || $acao === 'editar') {
        fcgp_render_editar_formulario($acao === 'editar' && isset($_GET['id']) ? (int) $_GET['id'] : 0);
        return;
    }
    $formularios = $wpdb->get_results('SELECT * FROM ' . fcgp_tabela_formularios() . ' ORDER BY id ASC');
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Formulários de Contato</h1>
        <a href="<?php echo esc_url(admin_url('admin.php?page=fcgp-formularios&acao=novo')); ?>" class="page-title-action">Adicionar novo</a>
        <hr class="wp-header-end">
        <?php
        if (isset($_GET['excluido'])) {
            fcgp_aviso_admin('Formulário excluído. Os envios já recebidos foram mantidos.');
        }
        ?>
        <p>Crie o formulário, monte os campos e defina quem recebe: vários e-mails e números de WhatsApp por formulário. Depois cole o shortcode na página.</p>
        <table class="widefat striped">
            <thead><tr><th>Formulário</th><th>Shortcode</th><th>E-mails que recebem</th><th>WhatsApp que recebe</th><th>Anexo</th><th>Ações</th></tr></thead>
            <tbody>
            <?php if (!$formularios) : ?>
                <tr><td colspan="6">Nenhum formulário ainda. Clique em “Adicionar novo”.</td></tr>
            <?php endif; ?>
            <?php foreach ($formularios as $form) : ?>
                <tr>
                    <td><strong><?php echo esc_html($form->titulo); ?></strong><br><small>#<?php echo (int) $form->id; ?> · <?php echo esc_html($form->slug); ?></small></td>
                    <td><code>[formulario_contato id="<?php echo (int) $form->id; ?>"]</code><br><code>[formulario_contato slug="<?php echo esc_attr($form->slug); ?>"]</code></td>
                    <td><?php echo esc_html(implode(', ', fcgp_lista_emails($form->destinatarios)) ?: '—'); ?></td>
                    <td><?php echo esc_html(implode(', ', fcgp_lista_numeros($form->whatsapp_numeros)) ?: '—'); ?></td>
                    <td><?php echo $form->anexo_ativo ? 'Sim (até ' . (int) $form->anexo_max_mb . ' MB)' : 'Não'; ?></td>
                    <td>
                        <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=fcgp-formularios&acao=editar&id=' . (int) $form->id)); ?>">Editar</a>
                        <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=fcgp-formularios&fcgp_acao=duplicar_formulario&id=' . (int) $form->id), 'fcgp_duplicar_formulario_' . (int) $form->id)); ?>">Duplicar</a>
                        <a class="button fcgp-excluir" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=fcgp-formularios&fcgp_acao=excluir_formulario&id=' . (int) $form->id), 'fcgp_excluir_formulario_' . (int) $form->id)); ?>">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function fcgp_render_campo_admin($campo, $indice) {
    $tipos = fcgp_tipos_campo();
    $precisa_opcoes = in_array($campo['tipo'], array('select', 'radio', 'checkbox'), true);
    ?>
    <div class="fcgp-campo">
        <div class="fcgp-campo-topo">
            <strong class="fcgp-campo-titulo"><?php echo esc_html($campo['rotulo'] ?: 'Novo campo'); ?></strong>
            <span>
                <button type="button" class="button fcgp-mover-cima" title="Mover para cima">↑</button>
                <button type="button" class="button fcgp-mover-baixo" title="Mover para baixo">↓</button>
                <button type="button" class="button fcgp-remover-campo">Remover</button>
            </span>
        </div>
        <div class="fcgp-grade">
            <label>Rótulo do campo
                <input type="text" name="campos[<?php echo (int) $indice; ?>][rotulo]" value="<?php echo esc_attr($campo['rotulo']); ?>" class="regular-text fcgp-rotulo">
            </label>
            <label>Nome do campo (slug)
                <input type="text" name="campos[<?php echo (int) $indice; ?>][nome]" value="<?php echo esc_attr($campo['nome']); ?>" class="regular-text">
                <small>Usado nos placeholders do assunto, ex.: {<?php echo esc_html($campo['nome'] ?: 'nome'); ?>}</small>
            </label>
            <label>Tipo
                <select name="campos[<?php echo (int) $indice; ?>][tipo]" class="fcgp-tipo">
                    <?php foreach ($tipos as $valor => $rotulo_tipo) : ?>
                        <option value="<?php echo esc_attr($valor); ?>" <?php selected($campo['tipo'], $valor); ?>><?php echo esc_html($rotulo_tipo); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Texto de exemplo (placeholder)
                <input type="text" name="campos[<?php echo (int) $indice; ?>][placeholder]" value="<?php echo esc_attr($campo['placeholder']); ?>" class="regular-text">
            </label>
            <label class="fcgp-opcoes" <?php echo $precisa_opcoes ? '' : 'style="display:none"'; ?>>Opções (uma por linha)
                <textarea name="campos[<?php echo (int) $indice; ?>][opcoes]" rows="4" class="regular-text"><?php echo esc_textarea($campo['opcoes']); ?></textarea>
            </label>
            <label class="fcgp-obrigatorio">
                <input type="checkbox" name="campos[<?php echo (int) $indice; ?>][obrigatorio]" value="1" <?php checked(!empty($campo['obrigatorio'])); ?>>
                Campo obrigatório
            </label>
        </div>
    </div>
    <?php
}

function fcgp_render_editar_formulario($id) {
    global $wpdb;
    $form = null;
    if ($id > 0) {
        $form = fcgp_buscar_formulario($id);
    }
    if (!$form) {
        $form = (object) array(
            'id' => 0, 'slug' => '', 'titulo' => '', 'campos_array' => fcgp_campos_exemplo(),
            'remetente_nome' => get_bloginfo('name'), 'remetente_email' => get_option('admin_email'),
            'destinatarios' => get_option('admin_email'), 'cc' => '', 'bcc' => '', 'whatsapp_numeros' => '',
            'assunto_email' => '[{formulario}] Novo contato de {nome}',
            'mensagem_sucesso' => 'Mensagem enviada com sucesso! Obrigado pelo contato, retornaremos em breve.',
            'texto_botao' => 'Enviar mensagem', 'anexo_ativo' => 0, 'anexo_max_mb' => 5,
            'anexo_extensoes' => 'pdf,jpg,jpeg,png,doc,docx',
        );
    }
    ?>
    <div class="wrap">
        <h1><?php echo $id > 0 ? 'Editar formulário' : 'Novo formulário'; ?></h1>
        <?php
        if (isset($_GET['salvo'])) {
            fcgp_aviso_admin('Formulário salvo. Shortcode: [formulario_contato id="' . (int) $form->id . '"]');
        }
        if (isset($_GET['duplicado'])) {
            fcgp_aviso_admin('Formulário duplicado. Ajuste o título e os destinatários e salve.');
        }
        ?>
        <form method="post">
            <?php wp_nonce_field('fcgp_salvar_formulario'); ?>
            <input type="hidden" name="id" value="<?php echo (int) $form->id; ?>">
            <table class="form-table">
                <tr><th scope="row">Nome do formulário</th>
                    <td><input type="text" name="titulo" value="<?php echo esc_attr($form->titulo); ?>" class="regular-text" required>
                    <?php if ($form->id) : ?><p class="description">Shortcode: <code>[formulario_contato id="<?php echo (int) $form->id; ?>"]</code> ou <code>[formulario_contato slug="<?php echo esc_attr($form->slug); ?>"]</code></p><?php endif; ?></td></tr>
                <tr><th scope="row">Slug (opcional)</th>
                    <td><input type="text" name="slug" value="<?php echo esc_attr($form->slug); ?>" class="regular-text">
                    <p class="description">Gerado automaticamente a partir do nome se ficar em branco.</p></td></tr>
            </table>

            <h2>Campos do formulário</h2>
            <p>Adicione, remova e reordene com as setas. Para lista suspensa, escolha única e múltipla, escreva as opções uma por linha.</p>
            <div id="fcgp-campos">
                <?php foreach ($form->campos_array as $indice => $campo) {
                    fcgp_render_campo_admin($campo, $indice);
                } ?>
            </div>
            <p><button type="button" class="button button-secondary" id="fcgp-adicionar-campo">+ Adicionar campo</button></p>
            <template id="fcgp-modelo-campo">
                <?php fcgp_render_campo_admin(array('rotulo' => 'Novo campo', 'nome' => '', 'tipo' => 'text', 'obrigatorio' => 0, 'placeholder' => '', 'opcoes' => ''), 9999); ?>
            </template>

            <h2>Quem recebe</h2>
            <table class="form-table">
                <tr><th scope="row">Remetente — nome</th>
                    <td><input type="text" name="remetente_nome" value="<?php echo esc_attr($form->remetente_nome); ?>" class="regular-text"></td></tr>
                <tr><th scope="row">Remetente — e-mail</th>
                    <td><input type="email" name="remetente_email" value="<?php echo esc_attr($form->remetente_email); ?>" class="regular-text">
                    <p class="description">Use um e-mail do domínio do site para não cair em spam. O “Responder” vai para o e-mail de quem preencheu o formulário.</p></td></tr>
                <tr><th scope="row">E-mails que recebem *</th>
                    <td><textarea name="destinatarios" rows="4" class="regular-text"><?php echo esc_textarea($form->destinatarios); ?></textarea>
                    <p class="description">Um e-mail por linha (ou separados por vírgula). Todos recebem cada envio.</p></td></tr>
                <tr><th scope="row">Cópia (CC)</th>
                    <td><textarea name="cc" rows="2" class="regular-text"><?php echo esc_textarea($form->cc); ?></textarea></td></tr>
                <tr><th scope="row">Cópia oculta (CCO/BCC)</th>
                    <td><textarea name="bcc" rows="2" class="regular-text"><?php echo esc_textarea($form->bcc); ?></textarea></td></tr>
                <tr><th scope="row">WhatsApp que recebe</th>
                    <td><textarea name="whatsapp_numeros" rows="4" class="regular-text" placeholder="(17) 99999-9999"><?php echo esc_textarea($form->whatsapp_numeros); ?></textarea>
                    <p class="description">Um número por linha, com DDD. O 55 do Brasil é adicionado automaticamente. Cada número recebe um resumo do envio pela API configurada em Configurações.</p></td></tr>
                <tr><th scope="row">Assunto do e-mail</th>
                    <td><input type="text" name="assunto_email" value="<?php echo esc_attr($form->assunto_email); ?>" class="large-text">
                    <p class="description">Placeholders: {formulario}, {site} e o nome de qualquer campo, ex.: {nome}, {assunto}.</p></td></tr>
            </table>

            <h2>Anexo e textos</h2>
            <table class="form-table">
                <tr><th scope="row">Permitir anexo</th>
                    <td><label><input type="checkbox" name="anexo_ativo" value="1" <?php checked(!empty($form->anexo_ativo)); ?>> Mostrar campo de anexo neste formulário</label></td></tr>
                <tr><th scope="row">Tamanho máximo do anexo (MB)</th>
                    <td><input type="number" name="anexo_max_mb" value="<?php echo (int) $form->anexo_max_mb; ?>" min="1" max="50" class="small-text"></td></tr>
                <tr><th scope="row">Extensões permitidas</th>
                    <td><input type="text" name="anexo_extensoes" value="<?php echo esc_attr($form->anexo_extensoes); ?>" class="regular-text">
                    <p class="description">Separadas por vírgula, ex.: pdf,jpg,png,doc,docx,zip</p></td></tr>
                <tr><th scope="row">Texto do botão</th>
                    <td><input type="text" name="texto_botao" value="<?php echo esc_attr($form->texto_botao); ?>" class="regular-text"></td></tr>
                <tr><th scope="row">Mensagem de sucesso</th>
                    <td><textarea name="mensagem_sucesso" rows="3" class="large-text"><?php echo esc_textarea($form->mensagem_sucesso); ?></textarea></td></tr>
            </table>

            <p class="submit"><button type="submit" name="fcgp_salvar_formulario" value="1" class="button button-primary">Salvar formulário</button>
            <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=fcgp-formularios')); ?>">Voltar à lista</a></p>
        </form>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 * Admin: envios recebidos
 * ---------------------------------------------------------------------- */
function fcgp_pagina_envios() {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    $detalhe_id = isset($_GET['ver']) ? (int) $_GET['ver'] : 0;
    if ($detalhe_id > 0) {
        $envio = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . fcgp_tabela_envios() . ' WHERE id = %d', $detalhe_id));
        echo '<div class="wrap"><h1>Envio #' . (int) $detalhe_id . '</h1>';
        if (!$envio) {
            echo '<p>Envio não encontrado.</p></div>';
            return;
        }
        $dados = json_decode($envio->dados, true);
        echo '<table class="widefat striped"><tbody>';
        echo '<tr><th>Data</th><td>' . esc_html(date_i18n('d/m/Y H:i', strtotime($envio->criado_em))) . '</td></tr>';
        echo '<tr><th>Formulário</th><td>' . esc_html($envio->formulario_titulo) . '</td></tr>';
        if (is_array($dados)) {
            foreach ($dados as $item) {
                echo '<tr><th>' . esc_html($item['rotulo']) . '</th><td>' . nl2br(esc_html($item['valor'])) . '</td></tr>';
            }
        }
        if ($envio->anexo_url) {
            echo '<tr><th>Anexo</th><td><a href="' . esc_url($envio->anexo_url) . '" target="_blank" rel="noopener">' . esc_html($envio->anexo_nome ?: 'Baixar anexo') . '</a></td></tr>';
        }
        echo '<tr><th>Status e-mail</th><td>' . esc_html($envio->status_email) . '</td></tr>';
        echo '<tr><th>Status WhatsApp</th><td>' . nl2br(esc_html($envio->status_whatsapp)) . '</td></tr>';
        echo '<tr><th>IP</th><td>' . esc_html($envio->ip) . '</td></tr>';
        echo '</tbody></table>';
        echo '<p><a class="button" href="' . esc_url(admin_url('admin.php?page=fcgp-envios')) . '">Voltar aos envios</a></p></div>';
        return;
    }

    $pagina = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;
    $por_pagina = 30;
    $offset = ($pagina - 1) * $por_pagina;
    $total = (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . fcgp_tabela_envios());
    $envios = $wpdb->get_results($wpdb->prepare(
        'SELECT * FROM ' . fcgp_tabela_envios() . ' ORDER BY id DESC LIMIT %d OFFSET %d',
        $por_pagina, $offset
    ));
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline">Envios Recebidos</h1>
        <a class="page-title-action" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=fcgp-envios&fcgp_exportar_csv=1'), 'fcgp_exportar_csv')); ?>">Exportar CSV</a>
        <hr class="wp-header-end">
        <?php if (isset($_GET['excluido'])) {
            fcgp_aviso_admin('Envio excluído.');
        } ?>
        <p>Todo envio fica guardado aqui, mesmo se o e-mail ou o WhatsApp falharem. Total: <?php echo (int) $total; ?>.</p>
        <table class="widefat striped">
            <thead><tr><th>Data</th><th>Formulário</th><th>Resumo</th><th>E-mail</th><th>WhatsApp</th><th>Ações</th></tr></thead>
            <tbody>
            <?php if (!$envios) : ?><tr><td colspan="6">Nenhum envio ainda.</td></tr><?php endif; ?>
            <?php foreach ($envios as $envio) :
                $dados = json_decode($envio->dados, true);
                $resumo = '';
                if (is_array($dados)) {
                    foreach (array_slice($dados, 0, 3) as $item) {
                        $resumo .= $item['rotulo'] . ': ' . $item['valor'] . ' · ';
                    }
                }
                ?>
                <tr>
                    <td><?php echo esc_html(date_i18n('d/m/Y H:i', strtotime($envio->criado_em))); ?></td>
                    <td><?php echo esc_html($envio->formulario_titulo); ?></td>
                    <td><?php echo esc_html(mb_substr(trim($resumo, ' ·'), 0, 160)); ?><?php echo $envio->anexo_url ? ' 📎' : ''; ?></td>
                    <td><?php echo esc_html($envio->status_email); ?></td>
                    <td><?php echo esc_html(mb_substr($envio->status_whatsapp, 0, 120)); ?></td>
                    <td>
                        <a class="button" href="<?php echo esc_url(admin_url('admin.php?page=fcgp-envios&ver=' . (int) $envio->id)); ?>">Ver</a>
                        <a class="button fcgp-excluir" href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=fcgp-envios&fcgp_acao=excluir_envio&id=' . (int) $envio->id), 'fcgp_excluir_envio_' . (int) $envio->id)); ?>">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
        $paginas = (int) ceil($total / $por_pagina);
        if ($paginas > 1) {
            echo '<div class="tablenav"><div class="tablenav-pages">';
            for ($p = 1; $p <= $paginas; $p++) {
                $classe = $p === $pagina ? 'button button-primary' : 'button';
                echo '<a class="' . esc_attr($classe) . '" href="' . esc_url(admin_url('admin.php?page=fcgp-envios&paged=' . $p)) . '">' . (int) $p . '</a> ';
            }
            echo '</div></div>';
        }
        ?>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 * Admin: configurações do WhatsApp
 * ---------------------------------------------------------------------- */
function fcgp_pagina_configuracoes() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $op = fcgp_configuracoes();
    ?>
    <div class="wrap">
        <h1>Configurações — WhatsApp</h1>
        <?php if (isset($_GET['salvo'])) {
            fcgp_aviso_admin('Configurações salvas.');
        } ?>
        <p>Mesma API do CRM usada na Vela Virtual. Cada formulário define quais números recebem; aqui fica a conexão.</p>
        <form method="post">
            <?php wp_nonce_field('fcgp_salvar_configuracoes'); ?>
            <table class="form-table">
                <tr><th scope="row">Enviar por WhatsApp</th>
                    <td><label><input type="checkbox" name="whatsapp_ativo" value="1" <?php checked(!empty($op['whatsapp_ativo'])); ?>> Ativo</label></td></tr>
                <tr><th scope="row">URL da API</th>
                    <td><input type="url" name="whatsapp_url" value="<?php echo esc_attr($op['whatsapp_url']); ?>" class="large-text">
                    <p class="description">Padrão do CRM Grupo Perussi: https://atendimento.grupoperussi.cloud/backend/api/messages/send</p></td></tr>
                <tr><th scope="row">Token (Bearer)</th>
                    <td><input type="password" name="whatsapp_token" value="" class="regular-text" autocomplete="new-password"
                        placeholder="<?php echo $op['whatsapp_token'] !== '' ? 'Token salvo — deixe em branco para manter' : 'Cole o token da API'; ?>">
                    <p class="description">O token fica salvo no banco do site e nunca é exibido. Deixe em branco para manter o atual.</p></td></tr>
                <tr><th scope="row">Fila do ticket (opcional)</th>
                    <td><input type="text" name="whatsapp_fila" value="<?php echo esc_attr($op['whatsapp_fila']); ?>" class="small-text">
                    <p class="description">Número da fila do CRM para registrar a mensagem num ticket (saveOnTicket). Em branco = não registra ticket.</p></td></tr>
            </table>
            <p class="submit"><button type="submit" name="fcgp_salvar_configuracoes" value="1" class="button button-primary">Salvar configurações</button></p>
        </form>
    </div>
    <?php
}

/* -------------------------------------------------------------------------
 * Frontend: shortcode
 * ---------------------------------------------------------------------- */
add_action('wp_enqueue_scripts', function () {
    wp_register_style('fcgp-formulario', FCGP_URL . 'assets/formulario.css', array(), FCGP_VERSION);
    wp_register_script('fcgp-formulario', FCGP_URL . 'assets/formulario.js', array(), FCGP_VERSION, true);
    wp_localize_script('fcgp-formulario', 'fcgpFormulario', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
    ));
});

add_shortcode('formulario_contato', function ($atts) {
    $atts = shortcode_atts(array('id' => '', 'slug' => ''), $atts, 'formulario_contato');
    $chave = $atts['id'] !== '' ? $atts['id'] : $atts['slug'];
    if ($chave === '') {
        $chave = 1;
    }
    $form = fcgp_buscar_formulario($chave);
    if (!$form) {
        return '<p>Formulário não encontrado.</p>';
    }
    wp_enqueue_style('fcgp-formulario');
    wp_enqueue_script('fcgp-formulario');

    ob_start();
    ?>
    <form class="fcgp-form" method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="action" value="fcgp_enviar">
        <input type="hidden" name="fcgp_form_id" value="<?php echo (int) $form->id; ?>">
        <?php wp_nonce_field('fcgp_enviar_' . (int) $form->id, 'fcgp_nonce'); ?>
        <div class="fcgp-honeypot" aria-hidden="true">
            <label>Não preencha este campo
                <input type="text" name="fcgp_website" value="" tabindex="-1" autocomplete="off">
            </label>
        </div>

        <?php foreach ($form->campos_array as $campo) :
            $nome = $campo['nome'];
            $obrigatorio = !empty($campo['obrigatorio']);
            $id_html = 'fcgp-' . (int) $form->id . '-' . $nome;
            ?>
            <div class="fcgp-campo-form">
                <?php if ($campo['tipo'] === 'consent') : ?>
                    <label class="fcgp-check" for="<?php echo esc_attr($id_html); ?>">
                        <input type="checkbox" id="<?php echo esc_attr($id_html); ?>" name="campos[<?php echo esc_attr($nome); ?>]" value="Sim" <?php echo $obrigatorio ? 'required' : ''; ?>>
                        <span><?php echo esc_html($campo['rotulo']); ?><?php echo $obrigatorio ? ' *' : ''; ?></span>
                    </label>
                <?php elseif ($campo['tipo'] === 'radio' || $campo['tipo'] === 'checkbox') : ?>
                    <span class="fcgp-rotulo"><?php echo esc_html($campo['rotulo']); ?><?php echo $obrigatorio ? ' *' : ''; ?></span>
                    <?php foreach (fcgp_opcoes_campo($campo) as $opcao) :
                        $opcao_id = $id_html . '-' . sanitize_title($opcao);
                        ?>
                        <label class="fcgp-check" for="<?php echo esc_attr($opcao_id); ?>">
                            <input type="<?php echo esc_attr($campo['tipo']); ?>" id="<?php echo esc_attr($opcao_id); ?>"
                                name="campos[<?php echo esc_attr($nome); ?>]<?php echo $campo['tipo'] === 'checkbox' ? '[]' : ''; ?>"
                                value="<?php echo esc_attr($opcao); ?>">
                            <span><?php echo esc_html($opcao); ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php else : ?>
                    <label class="fcgp-rotulo" for="<?php echo esc_attr($id_html); ?>">
                        <?php echo esc_html($campo['rotulo']); ?><?php echo $obrigatorio ? ' *' : ''; ?>
                    </label>
                    <?php if ($campo['tipo'] === 'arquivo') :
                        $extensoes_campo = array_filter(array_map('trim', explode(',', strtolower($form->anexo_extensoes))));
                        $accept_campo = implode(',', array_map(function ($ext) { return '.' . $ext; }, $extensoes_campo));
                        ?>
                        <input type="file" id="<?php echo esc_attr($id_html); ?>" name="campos[<?php echo esc_attr($nome); ?>]"
                            accept="<?php echo esc_attr($accept_campo); ?>" <?php echo $obrigatorio ? 'required' : ''; ?>>
                        <small class="fcgp-ajuda">Até <?php echo (int) $form->anexo_max_mb; ?> MB: <?php echo esc_html(implode(', ', $extensoes_campo)); ?></small>
                    <?php elseif ($campo['tipo'] === 'textarea') : ?>
                        <textarea id="<?php echo esc_attr($id_html); ?>" name="campos[<?php echo esc_attr($nome); ?>]" rows="5"
                            placeholder="<?php echo esc_attr($campo['placeholder']); ?>" <?php echo $obrigatorio ? 'required' : ''; ?>></textarea>
                    <?php elseif ($campo['tipo'] === 'select') : ?>
                        <select id="<?php echo esc_attr($id_html); ?>" name="campos[<?php echo esc_attr($nome); ?>]" <?php echo $obrigatorio ? 'required' : ''; ?>>
                            <option value="">Selecione…</option>
                            <?php foreach (fcgp_opcoes_campo($campo) as $opcao) : ?>
                                <option value="<?php echo esc_attr($opcao); ?>"><?php echo esc_html($opcao); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else :
                        $tipos_html = array('text' => 'text', 'email' => 'email', 'tel' => 'tel', 'number' => 'number', 'date' => 'date', 'url' => 'url');
                        $tipo_html = isset($tipos_html[$campo['tipo']]) ? $tipos_html[$campo['tipo']] : 'text';
                        ?>
                        <input type="<?php echo esc_attr($tipo_html); ?>" id="<?php echo esc_attr($id_html); ?>"
                            name="campos[<?php echo esc_attr($nome); ?>]"
                            placeholder="<?php echo esc_attr($campo['placeholder']); ?>"
                            <?php echo $obrigatorio ? 'required' : ''; ?>>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if (!empty($form->anexo_ativo)) :
            $extensoes = array_filter(array_map('trim', explode(',', strtolower($form->anexo_extensoes))));
            $accept = implode(',', array_map(function ($ext) { return '.' . $ext; }, $extensoes));
            ?>
            <div class="fcgp-campo-form">
                <label class="fcgp-rotulo" for="fcgp-<?php echo (int) $form->id; ?>-anexo">
                    Anexo (até <?php echo (int) $form->anexo_max_mb; ?> MB: <?php echo esc_html(implode(', ', $extensoes)); ?>)
                </label>
                <input type="file" id="fcgp-<?php echo (int) $form->id; ?>-anexo" name="anexo" accept="<?php echo esc_attr($accept); ?>">
            </div>
        <?php endif; ?>

        <div class="fcgp-mensagem" role="status" aria-live="polite"></div>
        <button type="submit" class="fcgp-botao"><?php echo esc_html($form->texto_botao ?: 'Enviar'); ?></button>
    </form>
    <?php
    return ob_get_clean();
});

/* -------------------------------------------------------------------------
 * Envio do formulário (AJAX, com suporte a anexo)
 * ---------------------------------------------------------------------- */
add_action('wp_ajax_fcgp_enviar', 'fcgp_ajax_enviar');
add_action('wp_ajax_nopriv_fcgp_enviar', 'fcgp_ajax_enviar');
function fcgp_ajax_enviar() {
    $form_id = isset($_POST['fcgp_form_id']) ? (int) $_POST['fcgp_form_id'] : 0;
    $form = $form_id > 0 ? fcgp_buscar_formulario($form_id) : null;
    if (!$form) {
        wp_send_json_error(array('mensagem' => 'Formulário não encontrado.'), 400);
    }
    if (!isset($_POST['fcgp_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['fcgp_nonce'])), 'fcgp_enviar_' . $form_id)) {
        wp_send_json_error(array('mensagem' => 'Sessão expirada. Recarregue a página e tente novamente.'), 403);
    }
    // Honeypot anti-spam: robô que preenche o campo escondido é ignorado
    // com resposta de sucesso, sem salvar nem enviar nada.
    if (!empty($_POST['fcgp_website'])) {
        wp_send_json_success(array('mensagem' => $form->mensagem_sucesso ?: 'Mensagem enviada com sucesso!'));
    }

    // Limite por IP: no máximo 5 envios por hora (proteção contra spam/abuso).
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    $chave_limite = 'fcgp_limite_' . md5($ip);
    $tentativas = (int) get_transient($chave_limite);
    if ($tentativas >= 5) {
        wp_send_json_error(array('mensagem' => 'Você já enviou várias mensagens. Aguarde um pouco e tente novamente.'), 429);
    }
    set_transient($chave_limite, $tentativas + 1, HOUR_IN_SECONDS);

    $brutos = isset($_POST['campos']) && is_array($_POST['campos']) ? wp_unslash($_POST['campos']) : array();
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cada valor é sanitizado por tipo abaixo.
    $dados = array();
    $valores_por_nome = array();
    $erros = array();
    $email_visitante = '';
    $nome_visitante = '';

    foreach ($form->campos_array as $campo) {
        $nome = $campo['nome'];
        $valor_bruto = isset($brutos[$nome]) ? $brutos[$nome] : '';
        $valor = '';
        if ($campo['tipo'] === 'checkbox') {
            $selecionados = is_array($valor_bruto) ? array_map('sanitize_text_field', $valor_bruto) : array();
            $validas = array_intersect($selecionados, fcgp_opcoes_campo($campo));
            $valor = implode(', ', $validas);
        } elseif ($campo['tipo'] === 'arquivo') {
            // O arquivo vem em $_FILES; aqui só registramos o nome dele.
            // A validação e a gravação acontecem no bloco do anexo abaixo.
            $valor = isset($_FILES['campos']['name'][$nome]) && is_string($_FILES['campos']['name'][$nome])
                ? sanitize_file_name(wp_unslash($_FILES['campos']['name'][$nome])) : '';
        } elseif ($campo['tipo'] === 'consent') {
            $valor = $valor_bruto === 'Sim' ? 'Sim' : '';
        } elseif ($campo['tipo'] === 'textarea') {
            $valor = sanitize_textarea_field(is_string($valor_bruto) ? $valor_bruto : '');
        } elseif ($campo['tipo'] === 'email') {
            $valor = sanitize_email(is_string($valor_bruto) ? $valor_bruto : '');
            if ($valor !== '' && $email_visitante === '') {
                $email_visitante = $valor;
            }
        } elseif ($campo['tipo'] === 'tel') {
            $valor = sanitize_text_field(is_string($valor_bruto) ? $valor_bruto : '');
            // Corrige o 55 duplicado de quem cola do histórico do telefone
            // e guarda formatado; número não reconhecido fica como veio.
            $formatado = $valor !== '' ? fcgp_formatar_numero($valor) : '';
            if ($formatado !== '') {
                $valor = $formatado;
            }
        } elseif ($campo['tipo'] === 'url') {
            $valor = esc_url_raw(is_string($valor_bruto) ? $valor_bruto : '');
        } elseif (in_array($campo['tipo'], array('select', 'radio'), true)) {
            $valor = sanitize_text_field(is_string($valor_bruto) ? $valor_bruto : '');
            if ($valor !== '' && !in_array($valor, fcgp_opcoes_campo($campo), true)) {
                $erros[] = 'Selecione uma opção válida em “' . $campo['rotulo'] . '”.';
                $valor = '';
            }
        } else {
            $valor = sanitize_text_field(is_string($valor_bruto) ? $valor_bruto : '');
        }
        if ($nome === 'nome' && $valor !== '') {
            $nome_visitante = $valor;
        }
        if (!empty($campo['obrigatorio']) && $valor === '') {
            $erros[] = $campo['tipo'] === 'consent'
                ? 'É necessário marcar o aceite: “' . $campo['rotulo'] . '”'
                : 'Preencha o campo obrigatório “' . $campo['rotulo'] . '”.';
        }
        if ($campo['tipo'] === 'email' && $valor !== '' && !is_email($valor)) {
            $erros[] = 'Informe um e-mail válido em “' . $campo['rotulo'] . '”.';
        }
        $dados[] = array('nome' => $nome, 'rotulo' => $campo['rotulo'], 'valor' => $valor);
        $valores_por_nome[$nome] = $valor;
    }

    // Anexo (quando o formulário permite).
    $anexo = array('url' => '', 'path' => '', 'nome' => '');
    // Fonte do arquivo: campo do tipo Arquivo ou o anexo geral do formulário.
    $arquivo_enviado = null;
    foreach ($form->campos_array as $campo_arquivo) {
        if ($campo_arquivo['tipo'] !== 'arquivo') {
            continue;
        }
        $nome_campo = $campo_arquivo['nome'];
        if (isset($_FILES['campos']['name'][$nome_campo]) && !empty($_FILES['campos']['name'][$nome_campo])) {
            $arquivo_enviado = array(
                'name' => $_FILES['campos']['name'][$nome_campo],
                'type' => isset($_FILES['campos']['type'][$nome_campo]) ? $_FILES['campos']['type'][$nome_campo] : '',
                'tmp_name' => isset($_FILES['campos']['tmp_name'][$nome_campo]) ? $_FILES['campos']['tmp_name'][$nome_campo] : '',
                'error' => isset($_FILES['campos']['error'][$nome_campo]) ? $_FILES['campos']['error'][$nome_campo] : UPLOAD_ERR_NO_FILE,
                'size' => isset($_FILES['campos']['size'][$nome_campo]) ? $_FILES['campos']['size'][$nome_campo] : 0,
            ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            break;
        }
    }
    if ($arquivo_enviado === null && !empty($form->anexo_ativo) && isset($_FILES['anexo']) && !empty($_FILES['anexo']['name'])) {
        $arquivo_enviado = $_FILES['anexo']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
    }
    if ($arquivo_enviado !== null) {
        $arquivo = $arquivo_enviado;
        if (!empty($arquivo['error']) && (int) $arquivo['error'] !== UPLOAD_ERR_OK) {
            $erros[] = 'Não foi possível enviar o anexo. Tente novamente.';
        } else {
            $max_bytes = max(1, (int) $form->anexo_max_mb) * 1024 * 1024;
            if ((int) $arquivo['size'] > $max_bytes) {
                $erros[] = 'O anexo passa do limite de ' . (int) $form->anexo_max_mb . ' MB.';
            }
            $extensoes = array_filter(array_map('trim', explode(',', strtolower($form->anexo_extensoes))));
            $nome_original = sanitize_file_name(wp_unslash($arquivo['name']));
            $extensao = strtolower(pathinfo($nome_original, PATHINFO_EXTENSION));
            if ($extensao === '' || !in_array($extensao, $extensoes, true)) {
                $erros[] = 'Tipo de anexo não permitido. Permitidos: ' . implode(', ', $extensoes) . '.';
            }
            // Validação de MIME com as funções do WordPress.
            $check = wp_check_filetype_and_ext($arquivo['tmp_name'], $nome_original);
            if (empty($check['ext']) || empty($check['type'])) {
                // Extensões que o WordPress não conhece por padrão (ex.: zip
                // em alguns hosts) só passam se estiverem na lista do form.
                if (!in_array($extensao, array('zip', 'rar', 'txt', 'csv'), true)) {
                    $erros[] = 'O anexo não parece ser um arquivo válido do tipo permitido.';
                }
            }
            if (!$erros) {
                $uploads = wp_upload_dir();
                $dir = $uploads['basedir'] . '/formulario-contato';
                if (!file_exists($dir)) {
                    wp_mkdir_p($dir);
                    // Impede listagem da pasta.
                    file_put_contents($dir . '/index.html', ''); // phpcs:ignore WordPress.WP.AlternativeFunctions
                }
                $nome_final = wp_generate_password(16, false) . '-' . $nome_original;
                $destino = $dir . '/' . $nome_final;
                if (move_uploaded_file($arquivo['tmp_name'], $destino)) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
                    $anexo = array(
                        'url' => $uploads['baseurl'] . '/formulario-contato/' . $nome_final,
                        'path' => $destino,
                        'nome' => $nome_original,
                    );
                } else {
                    $erros[] = 'Não foi possível salvar o anexo no servidor.';
                }
            }
        }
    }

    if ($erros) {
        if ($anexo['path'] && file_exists($anexo['path'])) {
            wp_delete_file($anexo['path']);
        }
        wp_send_json_error(array('mensagem' => implode(' ', $erros)), 422);
    }

    // 1) Salva o envio no banco antes de qualquer disparo.
    global $wpdb;
    $wpdb->insert(fcgp_tabela_envios(), array(
        'formulario_id' => (int) $form->id,
        'formulario_titulo' => $form->titulo,
        'dados' => wp_json_encode($dados),
        'anexo_url' => $anexo['url'],
        'anexo_path' => $anexo['path'],
        'anexo_nome' => $anexo['nome'],
        'status_email' => 'Pendente',
        'status_whatsapp' => 'Pendente',
        'ip' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '',
        'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '',
        'criado_em' => current_time('mysql'),
    ));
    $envio_id = (int) $wpdb->insert_id;

    // 2) E-mail para todos os destinatários (falha aqui não perde o envio).
    $status_email = fcgp_enviar_emails($form, $dados, $valores_por_nome, $email_visitante, $anexo);

    // 3) WhatsApp para cada número cadastrado no formulário.
    $status_whatsapp = fcgp_enviar_whatsapps($form, $dados, $nome_visitante, $anexo);

    $wpdb->update(fcgp_tabela_envios(), array(
        'status_email' => $status_email,
        'status_whatsapp' => $status_whatsapp,
    ), array('id' => $envio_id));

    /**
     * Disparado depois que um envio é salvo e disparado.
     * Permite integrações externas (ex.: webhook do n8n).
     */
    do_action('formulario_contato_apos_envio', $envio_id, $form, $dados, $anexo);

    wp_send_json_success(array(
        'mensagem' => $form->mensagem_sucesso ?: 'Mensagem enviada com sucesso! Obrigado pelo contato.',
    ));
}

function fcgp_montar_assunto($form, $valores_por_nome) {
    $assunto = $form->assunto_email !== '' ? $form->assunto_email : '[{formulario}] Novo envio';
    $substituicoes = array(
        '{formulario}' => $form->titulo,
        '{site}' => get_bloginfo('name'),
    );
    foreach ($valores_por_nome as $nome => $valor) {
        $substituicoes['{' . $nome . '}'] = $valor;
    }
    $assunto = str_replace(array_keys($substituicoes), array_values($substituicoes), $assunto);
    // Remove placeholders de campos vazios/inexistentes e espaços duplicados.
    $assunto = preg_replace('/\{[a-z0-9_]+\}/', '', $assunto);
    return trim(preg_replace('/\s+/', ' ', $assunto));
}

function fcgp_enviar_emails($form, $dados, $valores_por_nome, $email_visitante, $anexo) {
    $destinatarios = fcgp_lista_emails($form->destinatarios);
    if (!$destinatarios) {
        return 'Sem destinatários cadastrados (envio guardado no painel)';
    }
    $assunto = fcgp_montar_assunto($form, $valores_por_nome);

    $linhas = array();
    $linhas[] = 'Novo envio pelo formulário "' . $form->titulo . '" do site ' . get_bloginfo('name') . ' (' . home_url('/') . ')';
    $linhas[] = 'Data: ' . date_i18n('d/m/Y H:i', current_time('timestamp'));
    $linhas[] = str_repeat('-', 50);
    foreach ($dados as $item) {
        $linhas[] = $item['rotulo'] . ': ' . ($item['valor'] !== '' ? $item['valor'] : '(não preenchido)');
    }
    if ($anexo['url'] !== '') {
        $linhas[] = str_repeat('-', 50);
        $linhas[] = 'Anexo: ' . $anexo['nome'] . ' — ' . $anexo['url'];
    }
    $corpo = implode("\n", $linhas);

    $remetente_nome = $form->remetente_nome !== '' ? $form->remetente_nome : get_bloginfo('name');
    $remetente_email = $form->remetente_email !== '' && is_email($form->remetente_email)
        ? $form->remetente_email : get_option('admin_email');
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . $remetente_nome . ' <' . $remetente_email . '>',
    );
    if ($email_visitante !== '' && is_email($email_visitante)) {
        $headers[] = 'Reply-To: ' . $email_visitante;
    }
    foreach (fcgp_lista_emails($form->cc) as $cc) {
        $headers[] = 'Cc: ' . $cc;
    }
    foreach (fcgp_lista_emails($form->bcc) as $bcc) {
        $headers[] = 'Bcc: ' . $bcc;
    }
    $anexos = $anexo['path'] !== '' && file_exists($anexo['path']) ? array($anexo['path']) : array();

    $enviados = 0;
    $falhas = array();
    foreach ($destinatarios as $destinatario) {
        if (wp_mail($destinatario, $assunto, $corpo, $headers, $anexos)) {
            $enviados++;
        } else {
            $falhas[] = $destinatario;
        }
    }
    if ($falhas && $enviados === 0) {
        return 'Falha no envio para: ' . implode(', ', $falhas) . ' (envio guardado no painel)';
    }
    if ($falhas) {
        return 'Enviado para ' . $enviados . ' e-mail(s); falhou para: ' . implode(', ', $falhas);
    }
    return 'Enviado para ' . $enviados . ' e-mail(s): ' . implode(', ', $destinatarios);
}

/**
 * Envia o resumo por WhatsApp para cada número do formulário, no mesmo
 * padrão da Vela Virtual (API do CRM Grupo Perussi, Bearer, saveOnTicket
 * opcional). Nunca interrompe o envio: devolve o status em texto.
 */
function fcgp_enviar_whatsapps($form, $dados, $nome_visitante, $anexo) {
    $op = fcgp_configuracoes();
    $numeros = fcgp_lista_numeros($form->whatsapp_numeros);
    if (!$numeros) {
        return 'Sem números de WhatsApp neste formulário';
    }
    if (empty($op['whatsapp_ativo']) || $op['whatsapp_url'] === '') {
        return 'WhatsApp desativado nas Configurações (envio guardado no painel)';
    }

    $linhas = array();
    $linhas[] = '📩 Novo contato pelo site — formulário "' . $form->titulo . '"';
    $linhas[] = 'Data: ' . date_i18n('d/m/Y H:i', current_time('timestamp'));
    foreach ($dados as $item) {
        if ($item['valor'] !== '') {
            $linhas[] = $item['rotulo'] . ': ' . $item['valor'];
        }
    }
    if ($anexo['url'] !== '') {
        $linhas[] = '📎 Anexo (' . $anexo['nome'] . '): ' . $anexo['url'];
    }
    $mensagem = implode("\n", $linhas);

    $resultados = array();
    foreach ($numeros as $numero) {
        $payload = array(
            'number' => $numero,
            'contactName' => $nome_visitante !== '' ? $nome_visitante : $form->titulo,
            'body' => $mensagem,
            'linkPreview' => true,
        );
        // Opcional: registrar a mensagem num ticket do CRM (número da fila).
        if ($op['whatsapp_fila'] !== '' && is_numeric($op['whatsapp_fila'])) {
            $payload['saveOnTicket'] = (int) $op['whatsapp_fila'];
        }
        /**
         * Permite adaptar o payload ao formato exato da API de WhatsApp usada.
         */
        $payload = apply_filters('formulario_contato_whatsapp_payload', $payload, $form, $dados);

        $headers = array('Content-Type' => 'application/json');
        if ($op['whatsapp_token'] !== '') {
            $headers['Authorization'] = 'Bearer ' . $op['whatsapp_token'];
        }
        $resposta = wp_remote_post($op['whatsapp_url'], array(
            'timeout' => 15,
            'headers' => $headers,
            'body' => wp_json_encode($payload),
        ));
        if (is_wp_error($resposta)) {
            $resultados[] = $numero . ': Erro: ' . $resposta->get_error_message();
        } else {
            $codigo = wp_remote_retrieve_response_code($resposta);
            $corpo = substr(wp_remote_retrieve_body($resposta), 0, 200);
            $resultados[] = $numero . ': HTTP ' . $codigo . ($corpo !== '' ? ' — ' . $corpo : '');
        }
    }
    return implode("\n", $resultados);
}
