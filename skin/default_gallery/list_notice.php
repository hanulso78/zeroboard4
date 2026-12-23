<div class="tg-item pin">
  <?php if ($zb_view_url) { ?><a class="tg-pic" href="<?=$zb_view_url?>"><?php } else { ?><span class="tg-pic"><?php } ?>
    <?php if ($zb_thumb) { ?><img src="<?=$zb_thumb?>" alt="" loading="lazy"><?php } else { ?><span class="tg-none">공지</span><?php } ?>
    <span class="tg-badge">공지</span>
  <?php if ($zb_view_url) { ?></a><?php } else { ?></span><?php } ?>
  <div class="tg-cap"><?=$hide_cart_start?><input type=checkbox name=cart value="<?=$data['no']?>"> <?=$hide_cart_end?><?=$subject?> <?php if ($comment_num) echo '<span class="cmt">' . trim($comment_num, '[]') . '</span>'; ?></div>
  <div class="tg-meta"><?=$name?> · <?=$reg_date?> · 조회 <?=$hit?></div>
</div>
<?php $tc_rows++; ?>
