<tr class="<?=$data['no'] == $no ? 'cur' : ($coloring % 2 ? 'r2' : 'r1')?>">
  <td class="num"><?=$data['no'] == $no ? '▶' : '&nbsp;'?></td>
  <td class="subj"><?=$insert?><?php if ($data['depth'] > 0) echo '<span class="re">↳</span> '; ?><?=$subject?> <?php if ($comment_num) echo '<span class="cmt">' . trim($comment_num, '[]') . '</span>'; ?></td>
  <td><?=$name?></td>
  <td class="date"><?=$reg_date?></td>
</tr>
<?php $coloring++; ?>
