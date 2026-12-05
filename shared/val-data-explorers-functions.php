<?php
/*
	WordPress hooks for the VAL Data Explorers page templates, for every site that runs them (VAL, MVAL).

	Deployed beside the templates, as <theme>/VAL_Data_Explorers/val-data-explorers-functions.php, and loaded by
	one line at the END of the theme's functions.php:

		require_once get_template_directory() . '/VAL_Data_Explorers/val-data-explorers-functions.php';

	This is the block that used to sit in the theme's functions.php between "BEGIN Changes for GBIF and VAL Data
	Explorers" and "END Changes for GBIF and VAL Data Explorers": as in the val theme on WP Engine (val and vcevaldev,
	checked 2026-12-03), less its gbif_dedicated_stylesheet hook (removed 2026-12-03). That enqueued the theme's
	css/gbif-data-styles.css, which does not exist, so every page requested it and got a 404. The explorer templates
	load vtatlasoflife.org's gbif-data-styles.css themselves. Each piece is skipped when the theme
	already defines it, so loading this while functions.php still has that block does nothing - no "cannot
	redeclare" error and no second filter. Delete the block from functions.php after adding the line above.
	(The other way round fails: with the require_once BEFORE the block, PHP stops at the block's duplicate
	function with a fatal error.)
*/

/*
	Page templates for the data explorers live in the theme's VAL_Data_Explorers/ folder, not its root.
	For pages found by slug (page-{slug}.php), look there instead.
 * @param array $templates A list of candidate template files.
 * @return array The list, with our templates' paths under VAL_Data_Explorers/.
 */
if (!function_exists('change_template_path')) {
  function change_template_path($templates) {

    // The custom sub-directory for page templates in your theme.
    $val_data_explorer_dir = 'VAL_Data_Explorers';

    // Don't use the custom template directory in unexpected cases.
    if(empty($templates) || ! is_array($templates)) {
      return $templates;
    }

    $page_template_id = 0;
    $count = count($templates);
    if($templates[0] === get_page_template_slug()) {
      // if there is a custom template, then our page-{slug}.php template is at the next index
      $page_template_id = 1;
    }

    // The last one in $templates is page.php, single.php, or archives.php depending on the type of template hierarchy being read.
    // Paths of all items starting from $page_template_id will get updated
    for ($i = $page_template_id; $i < $count ; $i++) {
      //Change the template directory for MVAL Data Explorers and MVAL Species Profile
      if ($templates[$i] == 'page-home.php' || $templates[$i] == 'page-data-explorer.php' || $templates[$i] == 'page-species-explorer.php' || $templates[$i] == 'page-species-profile.php' || $templates[$i] == 'page-lit-explorer.php') {
          $templates[$i] = $val_data_explorer_dir . '/' . $templates[$i];
      }
    }

    return $templates;
  }
  add_filter('page_template_hierarchy', 'change_template_path');
}

/*
	The server our templates load the explorers' css and js from (VAL_Data_Explorers, VAL_Species_Page,
	VAL_Web_Utilities): vtatlasoflife.org, or staging.vtatlasoflife.org for a WordPress host with 'dev' in its name.
*/
if (!function_exists('get_val_server_name')) {
  function get_val_server_name() {

      $hostname = $_SERVER['HTTP_HOST'];

      $val_server_name = "vtatlasoflife.org";

      if (strpos($hostname, 'dev') !== false) {
          $val_server_name = "staging.vtatlasoflife.org";
      }

      return $val_server_name;
  }
  add_action('wp', 'get_val_server_name');
}

/*
	Let the GBIF explorer pages take ?year=YYYY or ?year=YYYY,YYYY. WordPress reads 'year' as a date-archive filter,
	so /gbif-explorer/?year=2000,2020 looks for that page published in that year, finds none and returns 404. The
	occurrence and literature widgets read 'year' from the address bar themselves and write it back as visitors
	filter, so links copied from these pages carry it. On pages using our occurrence or literature templates, by
	template or by slug, drop 'year' from WordPress's query; the address bar keeps it for the widget.
 * @param array $vars The query variables WordPress parsed from the request.
 * @return array The variables, without 'year' on our explorer pages.
 */
if (!function_exists('val_explorers_allow_year_param')) {
  function val_explorers_allow_year_param($vars) {

    if (!isset($vars['year'])) {
      return $vars;
    }

    $explorer_templates = array('page-data-explorer.php', 'page-lit-explorer.php');

    $page = null;
    if (!empty($vars['pagename'])) {
      $page = get_page_by_path($vars['pagename']);
    } elseif (!empty($vars['page_id'])) {
      $page = get_post((int) $vars['page_id']);
    }
    if (!$page) {
      return $vars;
    }

    $template = basename((string) get_page_template_slug($page)); // custom template, e.g. VAL_Data_Explorers/page-data-explorer.php
    $by_slug = 'page-' . $page->post_name . '.php';                // or page-{slug}.php from the template hierarchy
    if (in_array($template, $explorer_templates, true) || in_array($by_slug, $explorer_templates, true)) {
      unset($vars['year']);
    }

    return $vars;
  }
  add_filter('request', 'val_explorers_allow_year_param');
}
