<tr class="pin">
  <td class="num"><span class="tag accent">공지</span></td>
  <?=$hide_category_start?><td class="c small"><?=$category_name?></td><?=$hide_category_end?>
  <td class="subj"><?=$hide_cart_start?><input type=checkbox name=cart value="<?=$data['no']?>"> <?=$hide_cart_end?><?=$subject?> <?php if ($comment_num) echo '<span class="cmt">' . trim($comment_num, '[]') . '</span>'; ?></td>
  <td><?=$name?></td>
  <td class="date"><?=$reg_date?></td>
  <td class="cnt"><?=$vote?></td>
  <td class="cnt"><?=$hit?></td>
</tr>
<?php $tc_rows++; ?>
