-- 기존 Zeroboard 4.1 형식의 테스트 데이터 (이 파일을 CP949 로 변환해서 euckr DB 에 넣습니다)
-- 실제 운영 DB 처럼 addslashes, &lt; 변환, MySQL PASSWORD() 해시를 흉내 냅니다.
SET NAMES euckr;

CREATE TABLE zetyx_member_table (
  no int(20) not null auto_increment primary key, group_no int(20) not null, user_id char(20) not null,
  password char(41) not null, board_name char(255) null default '', name char(20) not null,
  level int(2) not null default 10, email char(255), homepage char(255), icq char(20), aol char(20), msn char(20),
  jumin char(41), comment text, point1 int(20) default 0, point2 int(20) default 0, job char(50), hobby char(50),
  home_address char(255), home_tel char(20), office_address char(255), office_tel char(20), handphone char(20),
  mailing char(1) default 0, birth int(13), picture char(255), reg_date int(13), openinfo char(1) default 1,
  is_admin char(1) default 3, new_memo char(1) default 0, open_email char(1) default 1, open_homepage char(1) default 1,
  open_icq char(1) default 1, open_aol char(1) default 1, open_msn char(1) default 1, open_comment char(1) default 1,
  open_job char(1) default 1, open_hobby char(1) default 1, open_home_address char(1) default 1,
  open_home_tel char(1) default 1, open_office_address char(1) default 1, open_office_tel char(1) default 1,
  open_handphone char(1) default 1, open_birth char(1) default 1, open_picture char(1) default 1,
  KEY group_no (group_no), KEY user_id (user_id)
);
CREATE TABLE zetyx_group_table (
  no int(20) not null auto_increment primary key, name char(20) not null, header_url char(255), header text,
  footer_url char(255), footer text, is_open char(1) not null default 1, icon char(255), use_join char(1) not null default 1,
  use_icon char(1) not null default 0, join_return_url char(255), member_num int(20) not null default 0,
  board_num int(20) not null default 0, join_level char(2) default 9, use_icq char(1) default 1, use_aol char(1) default 0,
  use_msn char(1) default 0, use_jumin char(1) default 0, use_comment char(1) default 1, use_job char(1) default 0,
  use_hobby char(1) default 0, use_home_address char(1) default 0, use_home_tel char(1) default 0,
  use_office_address char(1) default 0, use_office_tel char(1) default 0, use_handphone char(1) default 0,
  use_mailing char(1) default 1, use_birth char(1) default 0, use_picture char(1) default 0
);
CREATE TABLE zetyx_admin_table (
  no int(11) not null auto_increment primary key, group_no int(20) unsigned not null, name char(40) not null,
  total_article int(20) default 0 not null, skinname char(255), header text, footer text, title char(255),
  header_url char(255), footer_url char(255), bg_image char(255), bg_color char(255) default '#ffffff',
  table_width int(4) default 95 not null, memo_num int(3) default 15 not null, page_num int(3) default 8 not null,
  only_board char(1) default 1 not null, cut_length int(11) default 0 not null, use_category char(1) default 0 not null,
  use_html char(1) default 1 not null, use_filter char(1) default 1 not null, use_status char(1) default 1 not null,
  max_upload_size int(11) default 2097152, use_pds char(1) default 0, pds_ext1 char(255) default '', pds_ext2 char(255) default '',
  use_homelink char(1) default 0 not null, use_filelink char(1) default 0 not null, use_cart char(1) default 0 not null,
  use_autolink char(1) default 1 not null, use_showip char(1) default 0 not null, use_comment char(1) default 1 not null,
  use_formmail char(1) default 1 not null, use_showreply char(1) default 1 not null, use_secret char(1) default 1 not null,
  use_alllist char(1) default 0 not null, grant_html int(2) default 2 not null, grant_list int(2) default 10 not null,
  grant_view int(2) default 10 not null, grant_comment int(2) default 10 not null, grant_write int(2) default 10 not null,
  grant_reply int(2) default 10 not null, grant_delete int(2) default 1 not null, grant_notice int(2) default 1 not null,
  grant_view_secret int(2) default 1 not null, filter text, avoid_tag text, avoid_ip text
);
CREATE TABLE zetyx_board_test (
  no int(20) unsigned not null auto_increment primary key, division int(10) default 1 not null,
  headnum int(20) default 0 not null, arrangenum int(20) default 0 not null, depth int(10) unsigned default 0 not null,
  prev_no int(20) default 0 not null, next_no int(20) default 0 not null, father int(20) default 0 not null,
  child int(20) default 0 not null, ismember int(20) default 0 not null, islevel int(2) default 10 not null,
  memo text, ip char(15), password char(41), name char(20) not null, homepage char(255), email char(255),
  subject char(250) not null, use_html char(1) default 0, reply_mail char(1) default 0, category int(11) default 1 not null,
  is_secret char(1) not null default 0, sitelink1 char(255), sitelink2 char(255), file_name1 char(255), file_name2 char(255),
  s_file_name1 char(255), s_file_name2 char(255), download1 int(11) default 0 not null, download2 int(11) default 0 not null,
  reg_date int(13) not null default 0, hit int(11) not null default 0, vote int(11) not null default 0,
  total_comment int(11) not null default 0, x char(255), y char(255)
);
CREATE TABLE zetyx_board_comment_test (
  no int(11) not null auto_increment primary key, parent int(11) not null, ismember int(20) default 0 not null,
  name char(20), password char(41), memo text, ip char(15), reg_date int(13)
);
CREATE TABLE zetyx_board_category_test (no int(11) not null auto_increment primary key, num int(11) default 0 not null, name char(100) not null);
CREATE TABLE zetyx_division_test (no int(10) not null auto_increment primary key, division int(10) not null default 1, num int(10) not null default 0);
CREATE TABLE zetyx_get_memo (no int(20) not null auto_increment primary key, member_no int(13) not null, member_from int(13) not null,
  subject char(200) not null, memo text not null, readed char(1) default 0 not null, reg_date int(13) not null);
CREATE TABLE zetyx_send_memo (no int(20) not null auto_increment primary key, member_no int(13) not null, member_to int(13) not null,
  subject char(200) not null, memo text not null, readed char(1) default 0 not null, reg_date int(13) not null);

INSERT INTO zetyx_group_table (no, name, member_num, board_num, header) VALUES (1, '옛날그룹', 3, 1, '<b>그룹 머리말</b>');

INSERT INTO zetyx_member_table (no, group_no, user_id, password, name, level, email, is_admin, jumin, reg_date, comment) VALUES
 (1, 1, 'oldadmin', PASSWORD('oldadmin1'), '관리자', 1, 'admin@example.com', '1', PASSWORD('8001011234567'), 1000000000, '안녕하세요'),
 (2, 1, 'olduser', OLD_PASSWORD('olduser2'), 'O\\\'Neil 홍길동', 9, 'user@example.com', '3', PASSWORD('9001011234567'), 1000000100, '똠방각하 &lt;3'),
 (3, 1, 'OldUser', PASSWORD('dup'), '중복', 9, '', '3', '', 1000000200, '');

INSERT INTO zetyx_admin_table (no, group_no, name, title, skinname, use_category, use_html, avoid_tag, total_article, filter)
 VALUES (1, 1, 'test', '테스트 게시판', 'nzeo_ver4_bbs', '1', '1', 'b,i,u,font', 3, '광고,도박');

INSERT INTO zetyx_board_category_test (no, num, name) VALUES (1, 2, '일반'), (2, 1, '질문');
INSERT INTO zetyx_division_test (division, num) VALUES (1, 3);

INSERT INTO zetyx_board_test (no, division, headnum, arrangenum, depth, father, child, ismember, islevel, memo, ip, password,
  name, subject, use_html, category, file_name1, s_file_name1, reg_date, hit, total_comment)
VALUES
 (1, 1, -1, 0, 0, 0, 2, 0, 10, '&lt;b&gt;안녕&lt;/b&gt;&nbsp;&nbsp;세상\n둘째 줄 \\"인용\\"', '10.0.0.1', PASSWORD('guestpw'),
  '손님', '제목 \\\'따옴표\\\' &lt;tag&gt;', '0', 1, 'data/test/한글파일.txt', '한글파일.txt', 1100000000, 12, 1),
 (2, 1, -1, 1, 1, 1, 0, 2, 3, '답글입니다', '10.0.0.2', PASSWORD('olduser2'),
  'O\\\'Neil 홍길동', '[re] 제목', '0', 2, '', '', 1100000100, 3, 0),
 (3, 1, -2000000000, 0, 0, 0, 0, 1, 1, '<b>공지</b> <script>alert(1)</script>\n두 줄', '10.0.0.3', PASSWORD('oldadmin1'),
  '관리자', '공지사항', '1', 1, '', '', 1100000200, 50, 0);

INSERT INTO zetyx_board_comment_test (no, parent, ismember, name, password, memo, ip, reg_date) VALUES
 (1, 1, 0, '댓글러', PASSWORD('cpw'), ' 댓글 <a href=http://a.com target=_blank>http://a.com</a> &lt;3 똠', '10.0.0.4', 1100000300);

INSERT INTO zetyx_get_memo (member_no, member_from, subject, memo, readed, reg_date) VALUES (1, 2, '쪽지 제목', '쪽지 내용', '0', 1100000400);
INSERT INTO zetyx_send_memo (member_no, member_to, subject, memo, readed, reg_date) VALUES (2, 1, '쪽지 제목', '쪽지 내용', '0', 1100000400);
