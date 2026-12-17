<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

function graph_controller()
{
    global $session,$route,$mysqli,$redis, $path, $settings;

    require_once "Modules/feed/feed_model.php";
    $feed = new Feed($mysqli,$redis,$settings["feed"]);

    require_once "Modules/graph/graph_model.php";
    $graph = new Graph($mysqli,$feed);

    $result = "";
    
    if ($route->action=="embed") {
        global $embed; $embed = true;
        $result = view("Modules/graph/embed.php", graph_view_args());
    }
    
    // Standard graph methods
    else if ($session['write'] && $route->action=="create" && isset($_POST['data'])) {
        $route->format="json";
        $result = $graph->create($session['userid'],post('data'));
    }
    
    else if ($session['write'] && $route->action=="update" && isset($_POST['id']) && isset($_POST['data'])) {
        $route->format="json";
        $result = $graph->update($session['userid'],post('id'),post('data'));
    }
    
    else if ($session['write'] && $route->action=="delete" && isset($_POST['id'])) {
        $route->format="json";
        $result = $graph->delete($session['userid'],post('id'));
    }
    
    else if ($route->action=="get" && isset($_GET['id'])) {
        $route->format="json";
        if (isset($session['userid'])) $userid = $session['userid']; else $userid = 0;
        $result = $graph->get($userid,get('id'));
    }

    else if ($session['read'] && $route->action=="getall") {
        $route->format="json";
        $result = $graph->getall($session['userid']);
    }

    else {
        if (!$session['read'] && !$session['public_userid']) return "";
        $result = view("Modules/graph/view.php", graph_view_args());
    }

    return array('content' => $result, 'fullwidth' => true);
}

// Validated url parameters and settings for the graph view and embed view
function graph_view_args()
{
    global $session, $route, $settings;

    // 32 character hex string
    $apikey = get('apikey', false, '');
    if (strlen($apikey) != 32 || !ctype_xdigit($apikey)) {
        $apikey = '';
    }

    // Saved graph id, the embed view also accepts graphid
    $load_saved = (int) get('load');
    if ($route->action == "embed" && (int) get('graphid') > 0) {
        $load_saved = (int) get('graphid');
    }

    return array(
        'apikey' => $apikey,
        'feedidsLH' => graph_parse_feedids(get('feedidsLH', false, '')),
        'feedidsRH' => graph_parse_feedids(get('feedidsRH', false, '')),
        'load_saved' => $load_saved > 0 ? (string) $load_saved : '',
        'min_feed_interval' => (int) ($settings['feed']['min_feed_interval'] ?? 10),
        'session_write' => (int) ($session['write'] ?? 0)
    );
}

// Comma separated feed ids, invalid entries are removed
function graph_parse_feedids($value)
{
    $ids = array_map('intval', explode(',', $value));
    return implode(',', array_filter($ids, function ($id) {
        return $id > 0;
    }));
}
