<h5 class="tz-nb-title"><?php echo EDIT_NEWSBOX1; ?></h5>

<?php
/**
 * ==========================================================
 * TravianZ Newsbox1 - SAFE REFACTOR
 * ==========================================================
 * - păstrează logica originală
 * - reduce apeluri mysqli duplicate
 * - adaugă fallback-uri sigure
 * - compatibil PHP 5+ / 7+
 * ==========================================================
 */

// ======================================================
// ONLINE USERS QUERY (optimizat + fallback)
// ======================================================
$online_total = 0;

$online_query = mysqli_query(
    $database->dblink,
    "SELECT COUNT(*) AS Total 
     FROM " . TB_PREFIX . "users 
     WHERE timestamp > " . (time() - (60 * 10)) . " 
     AND tribe != 0 AND tribe != 4 AND tribe != 5"
);

if ($online_query) {
    $row = mysqli_fetch_assoc($online_query);
    if ($row && isset($row['Total'])) {
        $online_total = (int)$row['Total'];
    }
}

// ======================================================
// TOP PLAYER QUERY (cu LIMIT 1 + fallback)
// ======================================================
$top_username = '-';

// BUG REPARAT: cu INCLUDE_ADMIN pornit nu exista deloc filtru pe access, iar cu
// INCLUDE_ADMIN oprit "access < 8" nu excludea conturile banate (access=0, 0 < 8
// e adevarat) - deci un jucator banat putea aparea ca "Top player" in sidebar.
// access > 0 exclude banul in ambele cazuri, pastrand comportamentul INCLUDE_ADMIN.
$top_query = mysqli_query(
    $database->dblink,
    "SELECT username 
     FROM " . TB_PREFIX . "users 
     WHERE " . (INCLUDE_ADMIN ? 'access > 0 AND ' : 'access > 0 AND access < 8 AND ') . "
     id > 5 
     AND tribe IN (1,2,3,6,7,8,9) 
     AND tribe > 0 
     ORDER BY oldrank ASC 
     LIMIT 1"
);

if ($top_query) {
    $row = mysqli_fetch_assoc($top_query);
    if ($row && !empty($row['username'])) {
        $top_username = $row['username'];
    }
}
?>

<div class="news tz-nb1">
<table width="100%">

<tr class="nb-ic nb-online">
<td align="left"><b><?php echo TZ_ONLINE_USERS; ?></b></td>
<td>: <font color="Red"><b><?php echo $online_total; ?> <?php echo TZ_NB_USERS; ?></b></font></td>
</tr>

<tr class="nb-ic nb-speed">
<td><b><?php echo CONF_SERV_SERVSPEED; ?></b></td>
<td><b>: <font color="Red"><?php echo SPEED; ?>x</font></b></td>
</tr>

<tr class="nb-ic nb-troops">
<td><b><?php echo CONF_SERV_TROOPSPEED; ?></b></td>
<td><b>: <font color="Red"><?php echo INCREASE_SPEED; ?>x</font></b></td>
</tr>

<tr class="nb-ic nb-evasion">
<td><b><?php echo CONF_SERV_EVASIONSPEED; ?></b></td>
<td><b>: <font color="Red"><?php echo EVASION_SPEED; ?></font></b></td>
</tr>

<tr class="nb-ic nb-map">
<td><b><?php echo CONF_SERV_MAPSIZE; ?></b></td>
<td><b>: <font color="Red"><?php echo WORLD_MAX; ?>x<?php echo WORLD_MAX; ?></font></b></td>
</tr>

<tr class="nb-ic nb-expand">
<td><b><?php echo TZ_VILLAGE_EXP; ?></b></td>
<td><b>: <font color="Red">
<?php
// păstrăm exact logica originală
if (CP == 0) {
    echo TZ_NB_FAST;
} else if (CP == 1) {
    echo TZ_NB_SLOW;
}
?>
</font></b></td>
</tr>

<tr class="nb-ic nb-protect">
<td><b><?php echo TZ_BEGINNERS_PROT; ?></b></td>
<td><b>: <font color="Red"><?php echo (PROTECTION / 3600); ?> <?php echo TZ_HRS; ?></font></b></td>
</tr>

<tr class="nb-ic nb-medal">
<td><b><?php echo CONF_SERV_MEDALINTERVAL; ?></b></td>
<td><b>: <font color="Red">
<?php
// logică identică, doar structurată mai clar
if (MEDALINTERVAL >= 86400) {
    echo (MEDALINTERVAL / 86400) . ' ' . TZ_NB_DAYS;
} else {
    echo (MEDALINTERVAL / 3600) . ' ' . TZ_NB_HOURS;
}
?>
</font></b></td>
</tr>

<tr class="nb-ic nb-start">
<td><b><?php echo TZ_SERVER_START; ?></b></td>
<td><b>: <font color="Red"><?php $tzStart = DateTime::createFromFormat('d.m.Y', START_DATE); echo ($tzStart && function_exists('tz_format_date')) ? tz_format_date($tzStart, 'd.m.Y') : START_DATE; ?></font></b></td>
</tr>

<tr class="nb-ic nb-peace">
<td><b><?php echo CONF_SERV_PEACESYST; ?></b></td>
<td><b>: <font color="Red">
<?php
// fallback safe pentru index
$peaceTypes = array(TZ_NB_PEACE_NONE, TZ_NB_PEACE_NORMAL, TZ_NB_PEACE_XMAS, TZ_NB_PEACE_NEWYEAR, TZ_NB_PEACE_EASTER);
echo isset($peaceTypes[PEACE]) ? $peaceTypes[PEACE] : TZ_NB_UNKNOWN;
?>
</font></b></td>
</tr>

<tr class="nb-ic nb-top">
<td><b><?php echo TZ_BEST_PLAYER; ?></b></td>
<td><b>: <font color="Red"><?php echo $top_username; ?></font></b></td>
</tr>

</table>
</div>