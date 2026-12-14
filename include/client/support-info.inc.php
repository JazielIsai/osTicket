<?php
/*
 * Support hours and response time shown in the client portal
 * (home page and the open-ticket side panel). Edit them here only.
 */
if (!function_exists('ap_support_info')) {
    function ap_support_info() {
        return array(
            'hours'    => __('Lunes a viernes, 9:00 a 18:00'),
            'response' => __('Respondemos en menos de 24 horas hábiles'),
        );
    }
}
