<?php


define('ZONAPAGOS_URL', plugin_dir_url(__FILE__));

/**
 * WC_Gateway_ZonaPagos class
 *
 * @author   ZonaPagos <info@zonavirtual.com>
 * @package  WooCommerce ZonaPagos Payments Gateway
 * @since    1.0.0
 */

// Exit if accessed directly.
if (!defined('ABSPATH')) {
	exit;
}

/**
 * ZonaPagos Gateway.
 *
 * @class    WC_Gateway_ZonaPagos
 * @version  1.0.7
 */
class WC_Gateway_ZonaPagos extends WC_Payment_Gateway
{
	/**
	 * Payment gateway Zona Pagos Redirect.
	 * @var string
	 */
	const ZONAPAGOS_REDIRECT_URL = 'https://www.zonapagos.com/';
	const ZONAPAGOS_VERIFICAR_LIVE = 'https://www.zonapagos.com/WsVerificarPagoV4/VerificarPagos.asmx?wsdl';
	const ZONAPAGOS_INICIAR_LIVE = 'https://www.zonapagos.com/ws_inicio_pagov2/Zpagos.asmx?wsdl';

	/**
	 * Payment gateway instructions.
	 * @var string
	 *
	 */
	protected $instructions;

	/**
	 * Whether the gateway is visible for non-admin users.
	 * @var boolean
	 *
	 */
	protected $hide_for_non_admin_users;

	/**
	 * Unique id for the gateway.
	 * @var string
	 *
	 */
	
	public $id = 'zonapagos';

	/**
	 * 
	 */
	public $icon;
	public $has_fields;
	public $method_title;
	public $method_description;
	public $enabled;
	public $title_payment;
	public $description_payment;
	public $id_commerce_zonapagos;
	public $path_commerce_zonapagos_cop;
	public $path_commerce_zonapagos_usd;
	public $key_code_commerce_zonapagos;
	public $user_commerce_zonapagos;
	public $pwd_commerce_zonapagos;
	public $code_service_commerce_zonapagos;
	public $email_commerce;
	public $phone_commerce;

	/**
	 * Constructor for the gateway.
	 */
	public function __construct()
	{

		$plugin_dir = plugin_dir_url(__FILE__);
		
		$this->icon = apply_filters( 'woocommerce_gateway_icon', $plugin_dir.'/assets/img/zonapagos.png' );
		$this->has_fields         = false;
		$this->supports           = array(
			'pre-orders',
			'products',
			'subscriptions',
			'subscription_cancellation',
			'subscription_suspension',
			'subscription_reactivation',
			'subscription_amount_changes',
			'subscription_date_changes',
			'multiple_subscriptions',
            'blocks',
		);

		$this->method_title       = __('ZonaPagos Payment - Zona Virtual S.A.', 'ZonaPagos payment method', 'woocommerce-gateway-zonapagos');
		$this->method_description = __('Pagos seguros con tarjetas d&eacute;bito (PSE) y tarjetas de cr&eacute;dito.', 'woocommerce-gateway-zonapagos');

		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();
		$this->enabled = $this->get_option('enabled');

		// Define user set variables.
		$this->title                    = $this->get_option('title');
		$this->description              = $this->get_option('description_payment');
		$this->instructions             = $this->get_option('instructions', $this->description);
		$this->hide_for_non_admin_users = $this->get_option('hide_for_non_admin_users');

		// Define zonapagos set variables.
		$this->id_commerce_zonapagos = $this->get_option('id_commerce_zonapagos');
        $this->path_commerce_zonapagos_cop = $this->get_option('path_commerce_zonapagos_cop');
        $this->path_commerce_zonapagos_usd = $this->get_option('path_commerce_zonapagos_usd');
        $this->key_code_commerce_zonapagos = $this->get_option('key_code_commerce_zonapagos');
        $this->user_commerce_zonapagos = (string) $this->get_option('user_commerce_zonapagos');
        $this->pwd_commerce_zonapagos = $this->get_option('pwd_commerce_zonapagos');
        $this->code_service_commerce_zonapagos = $this->get_option('code_service_commerce_zonapagos');
        $this->email_commerce = $this->get_option('email_commerce');
        $this->phone_commerce = $this->get_option('phone_commerce');

		// Actions.
		add_action('woocommerce_receipt_zonapagos', array($this, 'receipt_page'));
		add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
		add_action('woocommerce_order_details_after_order_table', array($this, 'payment_details'));
        add_filter('woocommerce_my_account_my_orders_actions', array($this, 'order_links'), 10, 2);
	
        add_action(
            'woocommerce_blocks_payment_method_type_registration',
            function( Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
                $payment_method_registry->register( new WC_Gateway_ZonaPagos_Blocks_Support() );
            }
        );
	}

	/**
	 * Initialise Gateway Settings Form Fields.
	 */
	public function init_form_fields()
	{

		$this->form_fields = array(
			'enabled' => array(
				'title' => __('Habilitado/Deshabilitado', 'woocommerce-zonapagos-gateway'),
				'type' => 'checkbox',
				'label' => __('Habilitar Zonapagos', 'woocommerce-zonapagos-gateway'),
				'default' => 'yes'
			),
			'title_payment' => array(
				'title' => __('T&iacute;tulo', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('T&iacute;tulo que los usuarios visualizan en el checkout de WooCommerce.', 'woocommerce-zonapagos-gateway'),
				'default' => 'ZonaPagos',
				'desc_tip' => false
			),
			'description_payment' => array(
				'title' => __('Description'),
				'type' => 'textarea',
				'description' => __('Descripci&oacute;n que los usuarios visualizan en el checkout de WooCommerce.', 'woocommerce-zonapagos-gateway'),
				'default' => 'Pagos seguros con tarjetas débito (PSE) y tarjetas de crédito',
				'desc_tip' => false
			),
			'id_commerce_zonapagos' => array(
				'title' => __('Identificador &uacute;nico del comercio', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('N&uacute;mero de identificacion del comercio. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'path_commerce_zonapagos_cop' => array(
				'title' => __('T Ruta &uacute;nico del comercio COP', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('Ruta para pagos. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => 't_pluginpr',
				'desc_tip' => false
			),
			'path_commerce_zonapagos_usd' => array(
				'title' => __('T Ruta &uacute;nico del comercio USD', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('Ruta para pagos. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => 't_ruta_usd',
				'desc_tip' => false
			),
			'key_code_commerce_zonapagos' => array(
				'title' => __('Clave inicio', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('Clave inicio del comercio. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'user_commerce_zonapagos' => array(
				'title' => __('Usuario V4', 'woocommerce-zonapagos-gateway'),
				'type' => 'text',
				'description' => __('Usuario generador del pago del comercio. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'pwd_commerce_zonapagos' => array(
				'title' => __('Contraseña V4'),
				'type' => 'text',
				'description' => __('Clave asignada del comercio. Este valor es suministrado por ZonaPagos.', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'code_service_commerce_zonapagos' => array(
				'title' => __('C&oacute;digo de servicio'),
				'type' => 'text',
				'description' => __('C&oacute;digo de recaudos maticulado en PSE y configurado en Zonapagos.', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'email_commerce' => array(
				'title' => __('Email de contacto'),
				'type' => 'text',
				'description' => __('Email de contacto para sus clientes (&aacute;rea de soporte)', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'phone_commerce' => array(
				'title' => __('Tel&eacute;fono de contacto'),
				'type' => 'text',
				'description' => __('Tel&eacute;fono de contacto para sus clientes (&aacute;rea de soporte)', 'woocommerce-zonapagos-gateway'),
				'default' => '',
				'desc_tip' => false
			),
			'order_status' => array(
				'title' => __('Estado del pedido después del pago', 'woocommerce-other-payment-gateway'),
				'type' => 'select',
				'options' => wc_get_order_statuses(),
				'default' => 'wc-completed',
				'description' => __('El estado del pedido predeterminado al utilizar la pasarela de ZonaPagos.', 'woocommerce-zonapagos-gatewa'),
			),
		);
	}


	/**
     * 
     * @param type $order
     * @return type
     */
    function get_zonapagos_args($order) {
        //Zonapagos Args
        $order_id = $order->get_id();

        $zonapagos_args = array(
            'id_tienda' => $this->id_commerce_zonapagos,
            'clave' => $this->key_code_commerce_zonapagos,
            'total_con_iva' => $order->get_total(),
            'valor_iva' => $order->get_total_tax(),
            'id_pago' => $order_id,
            'descripcion_pago' => 'Pago orden No. ' . $order_id,
            'email' => $order->get_billing_email(),
            'id_cliente' => $order->get_user_id(),
            'tipo_id' => '7',
            'nombre_cliente' => $order->get_billing_first_name(),
            'apellido_cliente' => $order->get_billing_last_name(),
            'telefono_cliente' => $order->get_billing_phone(),
            'info_opcional1' => '',
            'info_opcional2' => '',
            'info_opcional3' => '',
            'codigo_servicio_principal' => (string) $this->code_service_commerce_zonapagos,
            'lista_codigos_servicio_multicredito' => null,
            'lista_nit_codigos_servicio_multicredito' => null,
            'lista_valores_con_iva' => null,
            'lista_valores_iva' => null,
            'total_codigos_servicio' => '0'
        );

        return $zonapagos_args;
    }


	 /**
     * 
     * @global type $woocommerce
     * @param type $order
     * @return boolean
     * @description verificar pago
     */
    function verify_payments($order_id) {

        global $woocommerce;

        try {
            $wsdl = self::ZONAPAGOS_VERIFICAR_LIVE;
            $client = new SoapClient($wsdl);
            $params = array(
                'int_id_comercio' => $this->id_commerce_zonapagos,
                'str_usr_comercio' => $this->user_commerce_zonapagos,
                'str_pwd_Comercio' => $this->pwd_commerce_zonapagos,
                'str_id_pago' => $order_id,
                'int_no_pago' => -1,
                'int_error' => 0,
                'int_cantidad_pagos' => 0
            );
            
            $result = $client->__soapCall('verificar_pago_v4', array($params));
        } catch (SoapFault $E) {
            echo '<p><strong>Error Service - Verify Payments ZonaPagos ' . $E->faultstring . '</strong></p>';
            exit();
        }

        $response = true;
        if ($result->verificar_pago_v4Result == 1) {
            $pagos = $result->int_cantidad_pagos;
            if ($pagos > 0) {
                $response = false;
            }
        } else {
            $response = false;
        }
        return $response;
    }

    /**
     * 
     * @global type $woocommerce
     * @param type $order_id
     * @return array
     */
    function cus($order_id) {

        global $woocommerce;

        try {
            $wsdl = self::ZONAPAGOS_VERIFICAR_LIVE;
            $client = new SoapClient($wsdl);
            $params = array(
                'int_id_comercio' => $this->id_commerce_zonapagos,
                'str_usr_comercio' => $this->user_commerce_zonapagos,
                'str_pwd_Comercio' => $this->pwd_commerce_zonapagos,
                'str_id_pago' => $order_id,
                'int_no_pago' => -1,
                'int_error' => 0,
                'int_cantidad_pagos' => 0
            );
            $result = $client->__soapCall('verificar_pago_v4', array($params));
        } catch (SoapFault $E) {
            echo '<p><strong>Error Service - ZonaPagos ' . $E->faultstring . '</strong></p>';
            exit();
        }

        $cus = [];
        if ($result->verificar_pago_v4Result == 1) {
            $pagos = $result->int_cantidad_pagos;
            $transacciones = explode("| ; |", $result->str_res_pago ?? '');
            $transacciones_array = [];
            foreach ($transacciones as $transaccion) {
                $transaccion_array = explode(" | ", $transaccion ?? '');
                if (sizeof($transaccion_array) > 1)
                    array_push($transacciones_array, $transaccion_array);
            }

            foreach ($transacciones_array as $transaccion) {
                $estado_pago = $transaccion[1];
                $forma_pago = $transaccion[14];
                if ($estado_pago == "999" && $forma_pago == "29") {
                    $cus[0] = $forma_pago;
                    $cus[1] = $transaccion[19];
                }
                if ($estado_pago == "4001" && $forma_pago == "32") {
                    $cus[0] = $forma_pago;
                }
            }
        }
        return $cus;
    }

    /**
     * 
     * @global type $woocommerce
     * @param type $order_id
     * @return string
     * @description Generate the zonapagos button link
     */
    function generate_zonapagos_form($order_id) {
        global $woocommerce;
        $order = new WC_Order($order_id);
        $zonapagos_adr = self::ZONAPAGOS_VERIFICAR_LIVE;

        $zonapagos_args = $this->get_zonapagos_args($order);
        $zonapagos_args_array = array();
        foreach ($zonapagos_args as $key => $value) {
            $zonapagos_args_array[] = '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" />';
        }
        wc_enqueue_js('
                $.blockUI({
                    message: "Thank you for your order. We are now redirecting you to Zonapagos to make payment.",
                    baseZ: 99999,
                    overlayCSS: { background: "#fff", opacity: 0.6 },
                    css: {
                        padding:        "20px",
                        zindex:         "9999999",
                        textAlign:      "center",
                        color:          "#555",
                        border:         "3px solid #aaa",
                        backgroundColor:"#fff",
                        cursor:         "wait",
                        lineHeight:     "24px",
                    }
                });
                
                jQuery("#zonapagos_payment_form").submit();
            ');
        $html_form = '<form action="' . esc_url($zonapagos_adr) . '" method="post" id="zonapagos_payment_form">'
                . implode('', $zonapagos_args_array)
                . '<input type="submit" class="button" id="wc_submit_zonapagos_payment_form" value="' . __('Pay via Zonapagos', 'tech') . '" /> <a class="button cancel" href="' . $order->get_cancel_order_url() . '">' . __('Cancel order &amp; restore cart', 'tech') . '</a>'
                . '</form>';

        return $html_form;
    }

	/**
	 * Process the payment and return the result.
	 *
	 * @param  int  $order_id
	 * @return array
	 */
	function process_payment($order_id) {

        global $wpdb;
        global $woocommerce;

        $checkout_url = wc_get_checkout_url();
        $order = wc_get_order($order_id);
        $pedido_pendientes = $wpdb->get_row($wpdb->prepare("SELECT p.ID,p.post_status,pm.meta_value,pm3.meta_value from $wpdb->posts p LEFT JOIN $wpdb->postmeta pm ON p.ID = pm.post_id AND pm.meta_key = '_payment_method' LEFT JOIN $wpdb->postmeta pm3 ON p.id = pm3.post_id AND pm3.meta_key = '_billing_email' where p.post_status = 'wc-pending' AND pm.meta_value = 'ZonaPAGOS' AND pm3.meta_value = %s AND p.ID != %d LIMIT 1", $order->get_billing_email(), $order_id));

        if (!$pedido_pendientes) {

            //Refactor
            $verify_payments = $this->verify_payments($order_id);

            try {
                $wsdl = self::ZONAPAGOS_INICIAR_LIVE;
                $client = new SoapClient($wsdl);
                $zonapagos_args = $this->get_zonapagos_args($order);
                $result = $client->__soapCall('inicio_pagoV2', array($zonapagos_args));
            } catch (SoapFault $E) {
                echo '<p><strong>Error Service - ZonaPagos ' . $E->faultstring . '</strong></p>';
                exit();
            }

            $identificador_pago = $result->inicio_pagoV2Result;

            /**
             * COP or USD
             */
            $t_ruta = (get_woocommerce_currency() == 'COP') ? $this->path_commerce_zonapagos_cop : ((get_woocommerce_currency() == 'USD') ? $this->path_commerce_zonapagos_usd : false);
            if (!$t_ruta) {

                $message = 'El tipo de Moneda ' . get_woocommerce_currency() . ' no es soportado por la pasarela ZonaPagos.';
				throw new Exception( $message );
                return array(
                    'result' => 'success',
                    'redirect' => $checkout_url
                );
            }

            $redirectUrl = str_replace(' ', '', self::ZONAPAGOS_REDIRECT_URL . strtolower(trim($t_ruta)) . '/pago.asp?estado_pago=iniciar_pago&identificador=' . $identificador_pago);
            
            // Mark as on-hold (we're awaiting the cheque)
            $order->update_status('wc-pending', __('En espera de pago', 'woocommerce-zonapagos-gateway'));

            // Reduce stock levels
            wc_reduce_stock_levels($order_id);
             if (isset($_POST[$this->id . '-admin-note']) && trim($_POST[$this->id . '-admin-note']) != '') {
            $order->add_order_note(esc_html($_POST[$this->id . '-admin-note']));
        }

            // Remove cart
            WC()->cart->empty_cart();

            return array(
                'result' => 'success',
                'redirect' => $redirectUrl
            );
            exit;
        } else {

            $cus = $this->cus($pedido_pendientes->ID);
            if (sizeof($cus) == 0) {
                $message = 'En este momento su N&uacute;mero de Referencia o Factura ' . $pedido_pendientes->ID . ' presenta un proceso de pago cuya transacci&oacute;n se encuentra PENDIENTE de recibir confirmaci&oacute;n por parte de su entidadfinanciera, por favor espere unos minutos y vuelva a consultar m&aacute;s tarde para verificar si su pago fue confirmado de forma exitosa. Si desea mayor informaci&oacute;n sobre el estado actual de su operaci&oacute;n puede comunicarse a nuestras l&iacute;neas de atenci&oacute;n al cliente ' . $this->phone_commerce . ' o enviar un correo electr&oacute;nico a ' . $this->email_commerce . '.';
            } elseif ($cus[0] == "32") {
                $message = 'En este momento su N&uacute;mero de Referencia o Factura ' . $pedido_pendientes->ID . ' presenta un proceso de pago cuya transacci&oacute;n se encuentra PENDIENTE de recibir confirmaci&oacute;n por parte de su entidadfinanciera, por favor espere unos minutos y vuelva a consultar m&aacute;s tarde para verificar si su pago fue confirmado de forma exitosa. Si desea mayor informaci&oacute;n sobre el estado actual de su operaci&oacute;n puede comunicarse a nuestras l&iacute;neas de atenci&oacute;n al cliente ' . $this->phone_commerce . ' o enviar un correo electr&oacute;nico a ' . $this->email_commerce . '.';
            } elseif ($cus[0] == "29") {
                $message = 'En este momento su N&uacute;mero de Referencia o Factura ' . $pedido_pendientes->ID . ' presenta un proceso de pago cuya transacci&oacute;n se encuentra PENDIENTE de recibir confirmaci&oacute;n por parte de su entidad financiera, por favor espere unos minutos y vuelva a consultar m&aacute;s tarde para verificar si su pago fue confirmado de forma exitosa. Si desea mayor informaci&oacute;n sobre el estado actual de su operaci&oacute;n puede comunicarse a nuestras l&iacute;neas de atenci&oacute;n al cliente ' . $this->phone_commerce . ' o enviar un correo electr&oacute;nico a ' . $this->email_commerce . ' y preguntar por el estado de la transacci&oacute;n: ' . $cus[1] . '.';
            }
			throw new Exception( $message );
           
            return array(
                'result' => 'success',
                'redirect' => $checkout_url
            );
            exit;
        }
    }

    /**
     * 
     * @param type $order
     */
    function receipt_page($order) {
        echo '<p>Thank you - your order is now pending payment. We are now redirecting you to Zonapagos to make payment.</p>';
        echo $this->generate_zonapagos_form($order);
    }

    /**
     * 
     * @param type $actions
     * @param type $order
     * @return type
     */
    function order_links($actions, $order) {
        if (get_post_meta($order->get_id(), '_payment_method', true) == 'zonapagos') {
            unset($actions['pay']);
            unset($actions['cancel']);
        }
        return $actions;
    }

    /**
     * 
     * @param type $order
     */
    function payment_details($order) {

        $order_id = $order->get_id();
        if (get_post_meta($order_id, '_payment_method', true) == 'zonapagos') {
            $payment_details = "<h2>Detalles del pago</h2>";
            $payment_details .= "<table class=\"shop_table order_details\">";
            $payment_details .= "<thead>";
            $payment_details .= "<tr>";
            $payment_details .= "<th class=\"product-name\">Concepto</th>";
            $payment_details .= "<th class=\"product-total\">Descripci&oacute;n</th>";
            $payment_details .= "</tr>";
            $payment_details .= "</thead>";
            $payment_details .= "<tbody>";
            $payment_details .= "<tr>";
            $payment_details .= "<td scope=\"row\">Identificaci&oacute;n del pago:</td>";
            $payment_details .= "<td class=\"product-total\">" . $order_id . "</td>";
            $payment_details .= "</tr>";
            $payment_details .= "<tr>";
            $payment_details .= "<td scope=\"row\">Medio de pago:</td>";
            $payment_details .= "<td class=\"product-total\">" . (( $value = get_post_meta($order_id, '_zp_forma_pago', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
            $payment_details .= "</tr>";
            $payment_details .= "<tr>";
            $payment_details .= "<td scope=\"row\">Estado en curso del pago:</td>";
            $payment_details .= "<td class=\"product-total\">" . (( $value = get_post_meta($order_id, '_zp_detalle_estado', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
            $payment_details .= "</tr>";
            if (get_post_meta($order_id, '_zp_id_forma_pago', true) == "29") {
                $payment_details .= "<tr>";
                $payment_details .= "<td scope=\"row\">Banco:</td>";
                $payment_details .= "<td class=\"product-total\">" . (( $value = get_post_meta($order_id, '_zp_nombre_banco', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
                $payment_details .= "</tr>";
                $payment_details .= "<tr>";
                $payment_details .= "<td scope=\"row\">C&oacute;digo &uacute;nico de seguimiento de la transacci&oacute;n en PSE (CUS):</td>";
                $payment_details .= "<td class=\"product-total\">" . (( $value = get_post_meta($order_id, '_zp_codigo_transaccion', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
                $payment_details .= "</tr>";
            } elseif (get_post_meta($order_id, '_zp_id_forma_pago', true) == "32") {
                $payment_details .= "<tr>";
                $payment_details .= "<td scope=\"row\">Franquicia:</td>";
                $payment_details .= "<td class=\"product-total\">" . (( $value = get_post_meta($order_id, '_zp_franquicia', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
                $payment_details .= "</tr>";
                $payment_details .= "<tr>";
                $payment_details .= "<td scope=\"row\">N&uacute;mero de tarjeta:</td>";
                $payment_details .= "<td class=\"product-total\">" . (( $value = '*' . get_post_meta($order_id, '_zp_num_tarjeta', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
                $payment_details .= "</tr>";
                $payment_details .= "<tr>";
                $payment_details .= "<td scope=\"row\">C&oacute;digo de recibo de la transacci&oacute;n:</td>";
                $payment_details .= "<td class=\"product-total\">" . (( $value = '*' . get_post_meta($order_id, '_zp_num_recibo', true) ) ? $value : 'No disponible. Intente mas tarde.') . "</td>";
                $payment_details .= "</tr>";
            }
            $payment_details .= "</tbody>";
            $payment_details .= "</table>";
            echo $payment_details;
        }
    }
}
