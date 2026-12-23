<?php
// 예전 include/get_reply.php 대체 (원글의 답글들을 list_reply.php 로 출력)
foreach (legacy_reply_items($__zb, (array) $data, false) as $__it) {
    unset($__it['data']);
    foreach ($__it as $__k => $__v) {
        $$__k = $__v;
    }
    include \LegacySkin::inc($dir . '/list_reply.php');
}
