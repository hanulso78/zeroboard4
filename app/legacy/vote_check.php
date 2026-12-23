<?php
// 예전 include/vote_check.php 대체 (zero_vote 스킨의 설문 항목 출력)
// 스킨 실행 범위 안에서 include 되므로 $__zb, $data, $dir 를 그대로 씁니다.
foreach (legacy_reply_items($__zb, (array) $data, true) as $__it) {
    unset($__it['data']);
    foreach ($__it as $__k => $__v) {
        $$__k = $__v;
    }
    include \LegacySkin::inc($dir . '/vote_list.php');
}
