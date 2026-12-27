<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Intercom',
    'bibliothek' => 'htmlauth/ic_lib.php',
    'lage' => 'ic_gesund_lage',
    'takt' => array('cron.01min', 'cron.daily'),
    'konfig' => array('data.json' => '.backup.json'),
    'sdk' => true,
    'vorher' => 'ic_sprache_laden',
);
