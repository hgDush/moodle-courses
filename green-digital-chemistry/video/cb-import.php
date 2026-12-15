<?php
// Store the course-introduction H5P in the site Content bank, validate it with Moodle's H5P validator.
define('CLI_SCRIPT', true);
require('/var/www/moodle/config.php');
\core\session\manager::set_user(get_admin());
$path = $argv[1];
$ctx = context_system::instance();
$fs = get_file_storage();
$draft = file_get_unused_draft_itemid();
$file = $fs->create_file_from_pathname(['contextid' => context_user::instance($USER->id)->id, 'component' => 'user',
    'filearea' => 'draft', 'itemid' => $draft, 'filepath' => '/', 'filename' => basename($path)], $path);
$cb = new \core_contentbank\contentbank();
foreach ($cb->search_contents('Green and Digital Chemistry', $ctx->id) as $old) { $old->get_content_type_instance()->delete_content($old); }
$content = $cb->create_content_from_file($ctx, $USER->id, $file);
$content->set_name('Green and Digital Chemistry - course introduction (interactive video)');
$factory = new \core_h5p\factory();
$h5pid = \core_h5p\helper::save_h5p($factory, $content->get_file(), (object)['frame' => 1, 'export' => 1, 'embed' => 0, 'copyright' => 1]);
echo ($h5pid ? "VALID, h5p id $h5pid" : "INVALID " . json_encode($factory->get_framework()->getMessages('error'))) . "\n";
echo "contentbank id " . $content->get_id() . "\n";
