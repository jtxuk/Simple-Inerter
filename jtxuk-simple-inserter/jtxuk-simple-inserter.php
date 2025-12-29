<?php
/*
Plugin Name: Jtxuk Simple Inserter
Description: Inserta un bloque (título + contenido) en distintas ubicaciones: footer, al final del contenido, mediante shortcode o con un hook manual. Soporta embebidos de Vimeo (URL o iframe) de forma segura. Añade opción para centrar y fijar ancho y ancho específico en móviles.
Version: 1.3
Author: jtxuk
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Jtxuk_Simple_Inserter {

    private $option_key = 'jtxuk_inserter_options';
    private $default_width = '640px'; // valor por defecto si no se escribe nada
    private $default_mobile_width = '100%'; // valor por defecto en móviles
    private $default_aspect_padding = '56.25%'; // 16:9 -> 9/16 = 56.25%
    private $mobile_breakpoint_px = 768; // breakpoint para aplicar ancho móvil

    public function __construct() {
        // Admin
        add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );

        // Front: load after options are registered
        add_action( 'init', array( $this, 'maybe_register_front_hooks' ) );
    }

    public function add_settings_page() {
        add_options_page(
            'Jtxuk Inserter',
            'Jtxuk Inserter',
            'manage_options',
            'jtxuk-inserter',
            array( $this, 'settings_page_html' )
        );
    }

    public function register_settings() {
        register_setting( 'jtxuk_inserter_group', $this->option_key, array( $this, 'validate_options' ) );
    }

    public function settings_page_html() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $opts = get_option( $this->option_key, array() );
        $title = isset( $opts['title'] ) ? $opts['title'] : '';
        $content = isset( $opts['content'] ) ? $opts['content'] : '';
        $method = isset( $opts['method'] ) ? $opts['method'] : 'footer';
        $manual_hook = isset( $opts['manual_hook'] ) ? $opts['manual_hook'] : '';
        $width = isset( $opts['width'] ) ? $opts['width'] : $this->default_width;
        $mobile_width = isset( $opts['mobile_width'] ) ? $opts['mobile_width'] : $this->default_mobile_width;
        ?>
        <div class="wrap">
            <h1>Jtxuk Inserter</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'jtxuk_inserter_group' ); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="jtxuk_title">Título</label></th>
                        <td><input name="<?php echo esc_attr( $this->option_key ); ?>[title]" id="jtxuk_title" type="text" class="regular-text" value="<?php echo esc_attr( $title ); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="jtxuk_content">Contenido (URL de Vimeo o iframe)</label></th>
                        <td>
                            <textarea name="<?php echo esc_attr( $this->option_key ); ?>[content]" id="jtxuk_content" rows="8" class="large-text"><?php echo esc_textarea( $content ); ?></textarea>
                            <p class="description">Pega aquí la URL del vídeo de Vimeo (recomendado) o el código <code>&lt;iframe&gt;</code> que te proporciona Vimeo. El plugin validará/sanitizará automáticamente.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Método de inserción</th>
                        <td>
                            <fieldset>
                                <label><input type="radio" name="<?php echo esc_attr( $this->option_key ); ?>[method]" value="footer" <?php checked( $method, 'footer' ); ?>> Insertar en el footer (wp_footer)</label><br>
                                <label><input type="radio" name="<?php echo esc_attr( $this->option_key ); ?>[method]" value="after_content" <?php checked( $method, 'after_content' ); ?>> Añadir al final del contenido de posts (the_content)</label><br>
                                <label><input type="radio" name="<?php echo esc_attr( $this->option_key ); ?>[method]" value="shortcode" <?php checked( $method, 'shortcode' ); ?>> Usar shortcode <code>[jtxuk_insert]</code></label><br>
                                <label><input type="radio" name="<?php echo esc_attr( $this->option_key ); ?>[method]" value="manual" <?php checked( $method, 'manual' ); ?>> Hook manual (escribe el nombre abajo)</label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="jtxuk_manual_hook">Hook manual</label></th>
                        <td>
                            <input name="<?php echo esc_attr( $this->option_key ); ?>[manual_hook]" id="jtxuk_manual_hook" type="text" class="regular-text" value="<?php echo esc_attr( $manual_hook ); ?>">
                            <p class="description">Si eliges "Hook manual", escribe el nombre del hook. Luego en la plantilla: <code>&lt;?php do_action('nombre_del_hook'); ?&gt;</code></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="jtxuk_width">Ancho (width)</label></th>
                        <td>
                            <input name="<?php echo esc_attr( $this->option_key ); ?>[width]" id="jtxuk_width" type="text" class="regular-text" value="<?php echo esc_attr( $width ); ?>">
                            <p class="description">Escribe el ancho deseado (ej.: <code>640px</code>, <code>80%</code> o solo <code>640</code> que será interpretado como 640px). La altura se mantiene proporcional (16:9).</p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><label for="jtxuk_mobile_width">Ancho móvil (mobile width)</label></th>
                        <td>
                            <input name="<?php echo esc_attr( $this->option_key ); ?>[mobile_width]" id="jtxuk_mobile_width" type="text" class="regular-text" value="<?php echo esc_attr( $mobile_width ); ?>">
                            <p class="description">Ancho máximo aplicado en pantallas pequeñas (<= <?php echo intval( $this->mobile_breakpoint_px ); ?>px). Ej.: <code>100%</code>, <code>320px</code> o solo <code>320</code> (-> 320px). Por defecto: 100%.</p>
                        </td>
                    </tr>

                </table>

                <?php submit_button(); ?>
            </form>

            <h2>Uso</h2>
            <ul>
                <li>Shortcode: escribe <code>[jtxuk_insert]</code> en el editor (si seleccionaste "shortcode").</li>
                <li>Hook manual: en un template (child theme) pon <code>&lt;?php do_action('tu_hook'); ?&gt;</code> con el nombre que configuraste.</li>
                <li>Footer/after_content no requieren cambios adicionales.</li>
            </ul>
        </div>
        <?php
    }

    /**
     * Valida y sanitiza opciones.
     * Soporta:
     * - URL de Vimeo -> utiliza wp_oembed_get() y permite el iframe resultante (filtrado).
     * - iframe de Vimeo -> se permite sólo si el src pertenece a vimeo.com
     * - texto/HTML normal -> se sanitiza con wp_kses_post
     * - ancho (width) -> acepta "640px", "80%" o "640" (-> "640px")
     * - mobile_width similar a width (acepta px, % o número -> px)
     */
    public function validate_options( $input ) {
        $out = array();
        $out['title'] = isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '';

        $raw = isset( $input['content'] ) ? trim( $input['content'] ) : '';

        // Helper: lista de atributos permitidos para iframe
        $allowed_iframe_attrs = array(
            'src' => true,
            'width' => true,
            'height' => true,
            'frameborder' => true,
            'allow' => true,
            'allowfullscreen' => true,
            'loading' => true,
            'referrerpolicy' => true,
            'allowtransparency' => true,
        );

        // función para verificar host vimeo
        $is_vimeo_src = function( $src ) {
            $p = parse_url( $src );
            if ( ! $p || empty( $p['host'] ) ) {
                return false;
            }
            $host = $p['host'];
            return ( stripos( $host, 'vimeo.com' ) !== false );
        };

        $out['content'] = '';

        if ( $raw === '' ) {
            $out['content'] = '';
        } else {
            // 1) Si contiene <iframe ...>, intentamos extraer el src y validar dominio
            if ( stripos( $raw, '<iframe' ) !== false ) {
                // Extraer src con regex simple
                if ( preg_match( '/src=[\'"]([^\'"]+)[\'"]/i', $raw, $m ) ) {
                    $src = $m[1];
                    if ( $is_vimeo_src( $src ) ) {
                        // permitir solo la etiqueta iframe con atributos limitados
                        $allowed = array( 'iframe' => $allowed_iframe_attrs );
                        $out['content'] = wp_kses( $raw, $allowed );
                        // Si quedó vacío por alguna razón, limpiamos
                        if ( trim( $out['content'] ) === '' ) {
                            $out['content'] = '';
                        }
                    } else {
                        // No es vimeo -> no permitimos el iframe por seguridad
                        $out['content'] = '';
                    }
                } else {
                    // iframe sin src válido -> lo descartamos
                    $out['content'] = '';
                }
            }
            // 2) Si parece una URL, y es de vimeo, usamos wp_oembed_get para obtener el embed
            elseif ( preg_match( '/^https?:\\/\\//i', $raw ) ) {
                $host = parse_url( $raw, PHP_URL_HOST );
                if ( $host && stripos( $host, 'vimeo.com' ) !== false ) {
                    // Intentar obtener el embed HTML por oEmbed
                    $embed = wp_oembed_get( $raw );
                    if ( $embed ) {
                        $allowed = array( 'iframe' => $allowed_iframe_attrs );
                        $out['content'] = wp_kses( $embed, $allowed );
                    } else {
                        // Si no hay oEmbed, dejamos vacío (o podrías guardar la URL como enlace)
                        $out['content'] = '';
                    }
                } else {
                    // No es vimeo: tratar como texto/HTML normal
                    $out['content'] = wp_kses_post( $raw );
                }
            }
            // 3) Si no es ni iframe ni URL, se trata como contenido HTML normal y sanitizamos
            else {
                $out['content'] = wp_kses_post( $raw );
            }
        }

        // Normalización y validación de ancho (desktop)
        $width_raw = isset( $input['width'] ) ? trim( $input['width'] ) : '';
        if ( $width_raw === '' ) {
            $out['width'] = $this->default_width;
        } else {
            // Si solo número -> px
            if ( is_numeric( $width_raw ) ) {
                $out['width'] = intval( $width_raw ) . 'px';
            }
            // Accept formats like 640px or 80%
            elseif ( preg_match( '/^\d+(\.\d+)?(px|%)$/i', $width_raw ) ) {
                $out['width'] = strtolower( $width_raw );
            } else {
                // inválido -> valor por defecto
                $out['width'] = $this->default_width;
            }
        }

        // Normalización y validación de ancho móvil (mobile_width)
        $mobile_raw = isset( $input['mobile_width'] ) ? trim( $input['mobile_width'] ) : '';
        if ( $mobile_raw === '' ) {
            $out['mobile_width'] = $this->default_mobile_width;
        } else {
            if ( is_numeric( $mobile_raw ) ) {
                $out['mobile_width'] = intval( $mobile_raw ) . 'px';
            } elseif ( preg_match( '/^\d+(\.\d+)?(px|%)$/i', $mobile_raw ) ) {
                $out['mobile_width'] = strtolower( $mobile_raw );
            } else {
                $out['mobile_width'] = $this->default_mobile_width;
            }
        }

        $allowed_methods = array( 'footer', 'after_content', 'shortcode', 'manual' );
        $out['method'] = isset( $input['method'] ) && in_array( $input['method'], $allowed_methods, true ) ? $input['method'] : 'footer';
        $out['manual_hook'] = isset( $input['manual_hook'] ) ? sanitize_text_field( $input['manual_hook'] ) : '';
        return $out;
    }

    public function maybe_register_front_hooks() {
        $opts = get_option( $this->option_key, array() );
        $method = isset( $opts['method'] ) ? $opts['method'] : 'footer';
        switch ( $method ) {
            case 'footer':
                add_action( 'wp_footer', array( $this, 'render_block' ), 10 );
                break;
            case 'after_content':
                add_filter( 'the_content', array( $this, 'append_to_content' ), 20 );
                break;
            case 'shortcode':
                add_shortcode( 'jtxuk_insert', array( $this, 'shortcode_handler' ) );
                break;
            case 'manual':
                $hook = isset( $opts['manual_hook'] ) ? $opts['manual_hook'] : '';
                if ( $hook ) {
                    add_action( $hook, array( $this, 'render_block' ) );
                }
                break;
        }
    }

    public function get_title() {
        $opts = get_option( $this->option_key, array() );
        return isset( $opts['title'] ) ? $opts['title'] : '';
    }

    public function get_content() {
        $opts = get_option( $this->option_key, array() );
        return isset( $opts['content'] ) ? $opts['content'] : '';
    }

    public function get_width() {
        $opts = get_option( $this->option_key, array() );
        return isset( $opts['width'] ) ? $opts['width'] : $this->default_width;
    }

    public function get_mobile_width() {
        $opts = get_option( $this->option_key, array() );
        return isset( $opts['mobile_width'] ) ? $opts['mobile_width'] : $this->default_mobile_width;
    }

    public function render_block() {
        $title = $this->get_title();
        $content = $this->get_content();
        $width = $this->get_width();
        $mobile_width = $this->get_mobile_width();
        $breakpoint = intval( $this->mobile_breakpoint_px );

        if ( empty( $title ) && empty( $content ) ) {
            return;
        }

        // Salida segura: title escapa texto, content ya fue sanitizado en admin con wp_kses/ oEmbed
        // Añadimos estilos inline para centrar y mantener aspecto (16:9).
        ?>
        <div class="jtxuk-inserter-block" style="text-align:center;">
            <?php if ( $title ) : ?>
                <h3 class="jtxuk-inserter-title" style="margin:0 0 .5em;"><?php echo esc_html( $title ); ?></h3>
            <?php endif; ?>

            <div class="jtxuk-inserter-inner" style="max-width:<?php echo esc_attr( $width ); ?>; margin:0 auto;">
                <style>
                    /* Scoped minimal CSS para el contenedor responsive */
                    .jtxuk-inserter-block .jtxuk-video-wrap{position:relative;padding-bottom:<?php echo esc_attr( $this->default_aspect_padding ); ?>;height:0;overflow:hidden}
                    .jtxuk-inserter-block .jtxuk-video-wrap iframe{position:absolute;top:0;left:0;width:100%;height:100%;border:0}

                    /* Ancho móvil: aplicar max-width diferente en pantallas pequeñas */
                    @media (max-width: <?php echo $breakpoint; ?>px) {
                        .jtxuk-inserter-block .jtxuk-inserter-inner {
                            max-width: <?php echo esc_attr( $mobile_width ); ?> !important;
                            /* permitir que ocupe el 100% del contenedor si mobile_width es % */
                            width: 100%;
                        }
                    }
                </style>

                <div class="jtxuk-video-wrap">
                    <?php
                    // Insertar el contenido ya sanitizado (iframe u oEmbed)
                    echo $content;
                    ?>
                </div>
            </div>
        </div>
        <?php
    }

    public function append_to_content( $content ) {
        // Solo en el loop principal y en singular de post
        if ( is_singular( 'post' ) && in_the_loop() && is_main_query() ) {
            ob_start();
            $this->render_block();
            $extra = ob_get_clean();
            return $content . $extra;
        }
        return $content;
    }

    public function shortcode_handler( $atts = array(), $content = null ) {
        ob_start();
        $this->render_block();
        return ob_get_clean();
    }
}

new Jtxuk_Simple_Inserter();