<?php
include '../config/database.php';

$type   = $_POST['type'];
$action = $_POST['action'];

function redirect($msg=null){
    $url="../pages/checksheet.php";
    if($msg) $url.="?error=".$msg;
    header("Location: $url");
    exit;
}

if ($type=='category' && $action=='delete') {
    $cek=$conn->prepare("SELECT COUNT(*) FROM checksheet_section WHERE category_id=?");
    $cek->bind_param("i",$_POST['id']);
    $cek->execute();
    $cek->bind_result($total); $cek->fetch();

    if($total>0) redirect("Kategori masih memiliki section");
}

if ($type=='section' && $action=='delete') {
    $cek=$conn->prepare("SELECT COUNT(*) FROM checksheet_item WHERE section_id=?");
    $cek->bind_param("i",$_POST['id']);
    $cek->execute();
    $cek->bind_result($total); $cek->fetch();

    if($total>0) redirect("Section masih memiliki item");
}

/* ===== CATEGORY ===== */
if ($type=='category') {
    if ($action=='insert') {
        $stmt=$conn->prepare("INSERT INTO checksheet_category(name,sort_order) VALUES(?,?)");
        $stmt->bind_param("si",$_POST['name'],$_POST['sort_order']);
    }
    if ($action=='update') {
        $stmt=$conn->prepare("UPDATE checksheet_category SET name=?,sort_order=? WHERE id=?");
        $stmt->bind_param("sii",$_POST['name'],$_POST['sort_order'],$_POST['id']);
    }
    if ($action=='delete') {
        $stmt=$conn->prepare("DELETE FROM checksheet_category WHERE id=?");
        $stmt->bind_param("i",$_POST['id']);
    }
}

/* ===== SECTION ===== */
if ($type=='section') {
    if ($action=='insert') {
        $stmt=$conn->prepare("INSERT INTO checksheet_section(category_id,section_name,sort_order) VALUES(?,?,?)");
        $stmt->bind_param("isi",$_POST['category_id'],$_POST['section_name'],$_POST['sort_order']);
    }
    if ($action=='update') {
        $stmt=$conn->prepare("UPDATE checksheet_section SET category_id=?,section_name=?,sort_order=? WHERE id=?");
        $stmt->bind_param("isii",$_POST['category_id'],$_POST['section_name'],$_POST['sort_order'],$_POST['id']);
    }
    if ($action=='delete') {
        $stmt=$conn->prepare("DELETE FROM checksheet_section WHERE id=?");
        $stmt->bind_param("i",$_POST['id']);
    }
}

/* ===== ITEM ===== */
if ($type=='item') {
    if ($action=='insert_multi') {
        foreach($_POST['item_name'] as $i=>$name){
            $stmt=$conn->prepare("INSERT INTO checksheet_item(section_id,item_name,standard,sort_order) VALUES(?,?,?,?)");
            $stmt->bind_param("issi",$_POST['section_id'],$name,$_POST['standard'][$i],$_POST['sort_order'][$i]);
            $stmt->execute();
        }
        redirect();
    }
    if ($action=='delete') {
        $stmt=$conn->prepare("DELETE FROM checksheet_item WHERE id=?");
        $stmt->bind_param("i",$_POST['id']);
    }
}

$stmt->execute();
redirect();
