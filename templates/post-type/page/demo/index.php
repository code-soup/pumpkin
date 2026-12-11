<?php

defined( 'ABSPATH' ) || die;

$sections = \CodeSoup\Pumpkin\ACF\Sections::create_for_current_post();
$sections->render_sections();