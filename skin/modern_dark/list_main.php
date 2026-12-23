<tr class="<?=($prev_no && $prev_no == $data['no']) ? 'cur' : ($coloring % 2 ? 'r2' : 'r1')?>">
  <td class="num"><?=$number?></td>
  <?=$hide_category_start?><td class="c small"><?=$category_name?></td><?=$hide_category_end?>
  <td class="subj"><?=$hide_cart_start?><input type=checkbox name=cart value="<?=$data['no']?>"> <?=$hide_cart_end?><?=$insert?><?php if ($data['depth'] > 0) echo '<span class="re">↳</span> '; ?><?php if ($data['is_secret']) echo '<span class="tag">비밀</span> '; ?><?=$subject?> <?php if ($comment_num) echo '<span class="cmt">' . trim($comment_num, '[]') . '</span>'; ?></td>
  <td><?=$name?></td>
  <td class="date"><?=$reg_date?></td>
  <td class="cnt"><?=$vote?></td>
  <td class="cnt"><?=$hit?></td>
</tr>
<?php $coloring++; $tc_rows++; ?>
