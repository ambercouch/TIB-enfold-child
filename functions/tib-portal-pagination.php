<?php
/** TIB list definitions and approval policy; no browser-supplied query/template settings. */
defined('ABSPATH') || exit;
add_filter('acclsc_load_more_loops', function ($loops) {
    $permission = function () { return function_exists('tib_staff_can_access') && tib_staff_can_access(); };
    $loops['tib-staff-resources'] = array('permission_callback'=>$permission, 'class'=>'tib-load-more-resources',
        'attributes'=>array('type'=>'documents','show'=>8,'tax'=>'document_type','term'=>'resource'));
    $loops['tib-staff-notices'] = array('permission_callback'=>$permission, 'class'=>'tib-load-more-notices',
        'attributes'=>array('type'=>'notices','show'=>8,'tax'=>'notice_audience','term'=>'staff','tax2'=>'notice_type','exclude2'=>'pinned','orderby'=>'date','order'=>'DESC'));
    return $loops;
});
add_filter('acclsc_shortcode_attributes', function ($atts) {
    // Match the existing saved shortcodes exactly; future editor-added filters must not be silently dropped.
    $sources = array(
        'staff-resorces'=>array('tib-staff-resources', array('wrapper'=>'false','type'=>'documents','tax'=>'document_type','term'=>'resource')),
        'staff'=>array('tib-staff-notices', array('wrapper'=>'false','type'=>'notices','tax'=>'notice_audience','term'=>'staff','tax2'=>'notice_type','exclude2'=>'pinned','orderby'=>'date','order'=>'desc'))
    );
    foreach ($sources as $slug=>$source) {
        $actual = $atts; $expected = $source[1]; ksort($actual); ksort($expected);
        if (is_page($slug) && $actual === $expected) { $atts['load_more'] = $source[0]; break; }
    }
    return $atts;
});
