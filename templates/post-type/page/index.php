<?php

// Don't allow direct access to file
defined( 'ABSPATH' ) || die;

$sections = \CodeSoup\Pumpkin\ACF\Sections::create_for_current_post();
$sections->render_sections();
