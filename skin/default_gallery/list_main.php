<?php $tc_cur = $prev_no && $prev_no == $data['no']; ?>
<div class="tg-item<?=$tc_cur ? ' cur' : ''?>">
  <?php if ($zb_view_url) { ?><a class="tg-pic" href="<?=$zb_view_url?>"><?php } else { ?><span class="tg-pic"><?php } ?>
    <?php if ($zb_thumb) { ?><img src="<?=$zb_thumb?>" alt="" loading="lazy"><?php } else { ?><span class="tg-none"><?=$data['is_secret'] ? '비밀글' : '사진 없음'?></span><?php } ?>
    <?php if ($zb_image_count > 1) { ?><span class="tg-count"><?=$zb_image_count?></span><?php } ?>
  <?php if ($zb_view_url) { ?></a><?php } else { ?></span><?php } ?>
  <div class="tg-cap"><?=$hide_cart_start?><input type=checkbox name=cart value="<?=$data['no']?>"> <?=$hide_cart_end?><?php if ($data['depth'] > 0) echo '<span class="re">↳</span> '; ?><?=$subject?> <?php if ($comment_num) echo '<span class="cmt">' . trim($comment_num, '[]') . '</span>'; ?></div>
  <div class="tg-meta"><?=$name?> · <?=$reg_date?> · 조회 <?=$hit?></div>
</div>
<?php $tc_rows++; ?>
