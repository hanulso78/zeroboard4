# Zeroboard 4 (modern)

Zeroboard 4.1 pl10 을 PHP 8.2+ / MariaDB 10.3+ (MySQL 5.7+) 에서 돌아가도록 다시 작성한 버전입니다.
모든 파일은 UTF-8 이고, DB 는 utf8mb4 입니다. 테이블 구조(`zetyx_*`)는 기존과 같아서 기존 데이터를 옮길 수 있습니다.

> 라이선스: 원본 Zeroboard 라이선스(`license.txt`)를 따릅니다. 개인적인 수정 사용은 허용되지만
> **수정한 프로그램의 재배포는 금지**되어 있고, 저작권 표시(화면 하단 Copyright / Zeroboard 링크)는 지우면 안 됩니다.

## 구성

```
public/        웹 문서 루트 (여기만 공개)
  index.php    모든 기능의 진입점 (index.php?act=list&id=free ...)
  zboard.php, view.php ...  예전 주소 → 새 주소로 301 이동
  latest.php   다른 페이지에 최근 글 넣기 (예전 최근 글 스킨, print_bbs() 등)
  skin.php     기존 스킨의 이미지/CSS 제공 (skin.php/<스킨>/<파일>)
  write_ok.php, comment_ok.php, list_all.php ...  기존 스킨 폼이 보내는 주소
app/           코드 (웹에서 접근 금지)
  config.php   설정 (설치 시 생성) / config.default.php 기본값
  lib/         DB, 인증, HTML 정화, 업로드 등
  actions/     게시판, 회원, 관리자 기능
  views/       화면 템플릿
  legacy/      기존 스킨용 예전 스크립트(script_list/write) 와 include 대체 파일
latest_skin/   예전 최근 글 스킨 (제로보드 배포본의 default, nzeo, 웹에서 직접 접근 금지)
skin/          제로보드 4 스킨 (nzeo_ver4_bbs, zero_vote, classic_board, classic_gallery, modern_dark_board, default_gallery, modern_dark_gallery 포함, 웹에서 직접 접근 금지)
storage/       업로드 파일, 로그, 변환된 스킨 (웹에서 접근 금지, 웹 서버가 쓸 수 있어야 함)
bin/           install.php, migrate.php, upgrade.php (CLI)
tests/         smoke_test.php (HTTP 기능/보안 테스트), skin_test.php (기존 스킨 호환), files_test.php (첨부 개수), latest_test.php (최근 글 스킨), gallery_test.php (갤러리, 썸네일/EXIF. 네 번째 인자로 갤러리 스킨 선택), skins_render_test.php (포함된 스킨 전체 화면), legacy_fixture.sql
deploy/        almalinux8-setup.sh (서버 준비 스크립트)
docs/          README 스크린샷
```

## 설치

1. 웹 서버 문서 루트(또는 Alias)를 `public/` 으로 지정합니다. `app/`, `storage/`, `bin/` 은 공개하면 안 됩니다.
2. `storage/` 를 웹 서버 사용자가 쓸 수 있게 합니다.
3. 설치:
   ```
   php bin/install.php --dsn="mysql:host=localhost;dbname=zb4;charset=utf8mb4" --db-user=zb4 --db-pass=... \
       --admin-id=admin --admin-name=관리자 --site-name="내 게시판"
   ```
   (관리자 비밀번호는 입력 프롬프트, `--admin-pass`, 또는 환경변수 `ZB_ADMIN_PASS`)

## 업그레이드

예전 버전으로 설치했다면 새 코드를 올린 뒤 한 번 실행합니다 (여러 번 실행해도 됩니다).

```
php bin/upgrade.php
```

없는 핵심 테이블과 칸을 추가하고, 이름이 바뀐 스킨(`tcltk_classic`·`classic` → `classic_board`, `modern_dark` → `modern_dark_board`, `tcltk_gallery` → `classic_gallery`)을 쓰는 게시판 설정을 새 이름으로 옮깁니다.

## 첨부 파일 개수

관리자 → 게시판 설정 → **첨부 파일 개수**(1~20, 기본 2)로 게시판마다 정합니다.

- 1, 2번 파일은 예전처럼 게시판 테이블(`file_name1/2`)에, 3번부터는 `board_file` 테이블에 저장합니다.
  그래서 예전 데이터와 예전 스킨은 그대로 동작하고, 예전 스킨에서는 1, 2번만 보입니다 (기본 화면과 classic_board 스킨은 모두 보임).
- 3번 이후 파일의 허용 확장자는 "파일 #2 이후 허용 확장자" 설정을 따릅니다.
- 최대 크기는 파일 하나 기준입니다. 여러 파일을 한 번에 올리므로 PHP 의 `post_max_size` 가
  (첨부 개수 × 최대 크기)보다 커야 하고, `max_file_uploads`(기본 20)보다 많이 둘 수 없습니다.

## 기존 제로보드에서 옮기기

```
php bin/migrate.php --legacy-dsn="mysql:host=localhost;dbname=old_db" --legacy-user=... --legacy-pass=... \
    --legacy-dir=/var/www/old/bbs
```

- 새 설정(app/config.php)의 DB 는 비어 있어야 합니다 (설치 대신 마이그레이션을 실행).
- EUC-KR/CP949 데이터를 UTF-8 로 변환합니다. (EUC-KR 컬럼, latin1 컬럼에 EUC-KR 이 들어간 경우 모두 처리.
  원래 UTF-8 이었다면 `--source-encoding=utf8`)
- 예전 방식으로 저장된 `\'`, `&lt;`, 코멘트의 자동링크 HTML 등을 원문으로 되돌립니다.
- 비밀번호(MySQL `PASSWORD()` / `OLD_PASSWORD()`)는 그대로 옮기고, 로그인하면 bcrypt 로 바뀝니다.
- 주민등록번호는 옮기지 않습니다.
- `--legacy-dir` 의 `data/` 에서 첨부파일을 `storage/uploads/` 로 복사합니다 (EUC-KR 파일 이름도 처리).
- 같은 아이디(대소문자만 다른 경우 포함)가 여러 개면 처음 것만 옮기고 경고를 출력합니다.

## 기존 스킨

예전 제로보드 4 스킨을 그대로 쓸 수 있습니다. `skin/` 폴더에 스킨 폴더를 넣고(EUC-KR 이어도 됨),
관리자 → 게시판 설정 → **화면(스킨)** 에서 고르면 됩니다. 마이그레이션한 게시판은 예전 스킨 이름을 그대로 가지므로,
같은 이름의 스킨이 `skin/` 에 있으면 예전 모습으로, 없으면 기본 화면으로 나옵니다.

- 스킨 PHP 파일은 처음 쓸 때 PHP 8 용으로 변환해 `storage/skin_cache` 에 저장합니다
  (EUC-KR → UTF-8, `<?` 짧은 태그, `$data[no]` 같은 따옴표 없는 배열 키, `eregi()` 등).
- 스킨에 넘기는 값(제목, 이름, 본문, 코멘트, 링크 등)은 모두 이스케이프되거나 HTML 정화를 거친 값이라 XSS 수정은 그대로 유지됩니다.
- 스킨의 POST 폼에는 CSRF 토큰을 자동으로 넣고, 추천/로그아웃/설문 투표 링크에는 토큰을 붙입니다.
- 스킨 안의 `include` 는 같은 스킨 폴더의 파일과 `include/vote_check.php`, `include/get_reply.php`(대체 구현)만 허용합니다.
- **보안상 차이**: 스킨이 인라인 스크립트와 `onclick` 등을 쓰기 때문에 스킨 화면에서는 CSP 에 `unsafe-inline` 을 허용합니다.
  기본 화면보다 XSS 방어가 한 겹 적습니다.
- **스킨 파일은 PHP 코드로 실행됩니다.** 믿을 수 있는 스킨만 넣으세요.
- 지원하지 않는 것: 미리보기, 그림창고(image_box), 선택 글 모아보기/이동/복사(삭제만 지원), 폼메일 레이어, 쪽지 알림 소리(Flash).
  DB 를 직접 조회하거나 제로보드 내부 파일을 include 하는 스킨은 그 부분이 동작하지 않습니다.

### nzeo_ver4_bbs 스킨

예전 제로보드 4 스킨을 고치지 않고 그대로 넣은 것입니다 (EUC-KR 원본 그대로).

| 목록 | 이미지 첨부 글 보기 |
|---|---|
| ![nzeo 목록](docs/screenshots/nzeo_list.png) | ![nzeo 보기](docs/screenshots/nzeo_view.png) |

### classic_board 스킨

[tcltk.co.kr](https://tcltk.co.kr/) 의 classic 테마(2005년 무렵 회색 테마)와 같은 모양으로 만든 스킨입니다.
모서리와 그림자 없이 볼록/오목 테두리를 쓰고, 색은 사이트와 같은 변수 이름을 씁니다.
목록 아래 색 선택에서 14가지(Navy, Gray, Green, Brown, Wine, Teal, Purple, Blue, Olive, Black, Midnight, Light, Sepia, Sky) 중 고를 수 있고,
사이트와 같은 쿠키(`tcltk_color`)에 저장되어 사이트에서 고른 색이 게시판에도 이어집니다.

| 목록 (Navy, 기본) | 목록 (Sepia) |
|---|---|
| ![목록](docs/screenshots/classic_board_list.png) | ![Sepia](docs/screenshots/classic_board_sepia.png) |

이미지 첨부 글 보기와 코멘트:

![보기](docs/screenshots/classic_board_view.png)

### classic_gallery 스킨 (사진첩)

classic_board 스킨과 같은 모양의 사진 게시판 스킨입니다.

- 목록은 썸네일 격자로 보여 주고, 사진이 여러 장이면 장수를 표시합니다.
- 보기에서는 큰 사진과 썸네일 줄을 보여 주고, 썸네일을 누르면 사진과 사진 정보(EXIF)가 바뀝니다. 큰 사진을 누르면 원본이 열립니다.
- 사진 정보: 크기, 카메라, 렌즈, 촬영 일시, 노출, 조리개, ISO, 초점 거리. **위치(GPS) 정보는 보여 주지 않습니다.**
- 썸네일(`index.php?act=thumb`, 240px / 1024px)은 처음 요청할 때 GD 로 만들어 `storage/thumbs/` 에 저장합니다.
  PHP 에 GD 가 없으면 원본을 그대로 보냅니다 (동작은 하지만 목록이 무거워짐). EXIF 는 PHP 의 exif 확장이 필요합니다.
- 첨부 개수 설정(최대 20)을 그대로 쓰므로, 사진 게시판은 개수를 넉넉히 두세요.
- 비밀글의 사진은 목록에 나오지 않고, 썸네일 주소도 비밀글 권한을 확인합니다.

| 목록 | 보기 |
|---|---|
| ![갤러리 목록](docs/screenshots/classic_gallery_list.png) | ![갤러리 보기](docs/screenshots/classic_gallery_view.jpg) |

### modern_dark_board 스킨

요즘 웹 서비스 느낌의 다크 테마 스킨입니다. 둥근 카드, 옅은 구분선, 시스템 글꼴(Pretendard 가 있으면 사용)을 씁니다.

- 글쓰기 버튼과 코멘트 등록은 강조 색(보라)으로, 공지/비밀/코멘트 수는 작은 배지로 표시합니다.
- 휴대폰에서는 `head.html` 의 viewport 설정으로 화면 너비에 맞추고, 번호/추천/조회 칸을 숨깁니다.
- 색은 `style.css` 맨 위의 CSS 변수(`--bg`, `--surface`, `--accent` 등)만 바꾸면 됩니다.

| 목록 | 보기 | 휴대폰 |
|---|---|---|
| ![modern_dark_board 목록](docs/screenshots/modern_dark_board_list.jpg) | ![modern_dark_board 보기](docs/screenshots/modern_dark_board_view.jpg) | ![modern_dark_board 휴대폰](docs/screenshots/modern_dark_board_mobile.jpg) |

**스킨의 `head.html`**: 스킨 폴더에 `head.html` 이 있으면 그 내용을 `<head>` 안에 그대로 넣습니다 (viewport, theme-color 등). 기존 스킨에는 없으므로 영향이 없습니다.

### default_gallery, modern_dark_gallery 스킨

classic_gallery 와 기능이 같은 사진 게시판 스킨을 두 가지 모양으로 더 넣었습니다. 썸네일 격자, 사진 넘겨 보기, 사진 정보(EXIF) 모두 같습니다.

- **default_gallery**: 기본 화면(스킨을 쓰지 않는 게시판)과 같은 밝은 색과 글꼴
- **modern_dark_gallery**: modern_dark_board 와 같은 다크 테마. 휴대폰에서는 두 줄 격자로 보입니다.

| | 목록 | 보기 |
|---|---|---|
| default_gallery | ![default_gallery 목록](docs/screenshots/default_gallery_list.png) | ![default_gallery 보기](docs/screenshots/default_gallery_view.jpg) |
| modern_dark_gallery | ![modern_dark_gallery 목록](docs/screenshots/modern_dark_gallery_list.png) | ![modern_dark_gallery 보기](docs/screenshots/modern_dark_gallery_view.jpg) |

갤러리 스크린샷의 사진은 Wikimedia Commons 의 CC0(퍼블릭 도메인) 사진입니다: [Clouds mirrored in a mountain lake](https://commons.wikimedia.org/wiki/File:Clouds_mirrored_in_a_mountain_lake_(Unsplash).jpg) (Ales Krivec), [Overgrown forest path](https://commons.wikimedia.org/wiki/File:Overgrown_forest_path_(Unsplash).jpg) (Kirill Nechmonya), [Snowy mountains in autumn](https://commons.wikimedia.org/wiki/File:Snowy_mountains_in_autumn_(Unsplash).jpg) (Casey Fyfe), [Sunset, Lone Ranch Beach, Oregon](https://commons.wikimedia.org/wiki/File:Sunset,_Lone_Ranch_Beach,_Oregon.jpg) (Bonnie Moreland), [Autumn forest on a slope](https://commons.wikimedia.org/wiki/File:Autumn_forest_on_a_slope_(Unsplash).jpg) (Anthony Gotter), [Peaceful waterfall](https://commons.wikimedia.org/wiki/File:Peaceful_waterfall_(Unsplash).jpg) (Jeffrey Workman).

## 최근 글 스킨 (latest_skin)

예전 제로보드의 최근 글 스킨(`latest_skin/<이름>/main.html`)을 그대로 쓸 수 있습니다.
템플릿의 약속어(`[subject]`, `[loop]..[/loop]`, `[notice_memo]`, `[img]` 등)는 `latest_skin/README.TXT` 에 있습니다.

```php
<?php require '/var/www/zb4/public/latest.php'; ?>
<?php print_bbs('nzeo/sky_bbs', '자유게시판', 'free', 5, 30); ?>          // 목록형 / 공지형
<?php print_gallery('default/default_gallery', '사진', 'photo', 10, 80, 80, 5); ?>
<?php print_survey('default/default_survey', '설문', 'vote'); ?>
```

iframe 으로 넣을 때: `latest.php?skin=nzeo/sky_bbs&id=free&num=5&title=자유게시판` (`type=gallery` / `type=survey`)

- 제목, 이름, 본문 등 글에서 온 값은 모두 이스케이프하거나 HTML 정화를 거칩니다. 템플릿과 PHP 에서 넘기는 제목은 HTML 그대로 씁니다.
- 비밀글은 나오지 않고, 목록 권한이 없거나 비공개 그룹이면 아무것도 출력하지 않습니다.
- 사진형은 1, 2번뿐 아니라 모든 첨부 중 첫 이미지를 씁니다. 이미지는 `skin.php/_latest/...` 로 제공합니다.
- iframe 페이지는 인라인 스타일만 허용하고 스크립트는 막습니다 (Flash 도 동작하지 않음).
- 설치 폴더 밖의 PHP 페이지에서 쓰면 `app/config.php` 에 `base_url`(예: `/zb4`)을 지정하세요.
- 다른 사람이 만든 최근 글 스킨도 폴더째 `latest_skin/` 에 넣으면 됩니다. 스킨 저작권은 제작자에게 있으니 공개 저장소에 올릴 때는 주의하세요.

## 보안 관련 변경

| 원본 문제 | 바뀐 점 |
|---|---|
| `extract($_POST)`, register_globals 흉내 → 변수 덮어쓰기 | 요청 값은 `g_str()/p_str()` 등으로만 읽음 |
| 쿼리에 값을 그대로 넣음 (SQL 인젝션) | 모든 쿼리 PDO prepared statement, 테이블 이름·정렬 컬럼은 허용 목록 검사 |
| 제목/이름/본문 출력 시 XSS | 출력은 모두 이스케이프, HTML 글은 허용 목록 기반 정화(DOM) 후 출력 |
| Referer 검사뿐인 CSRF 방어 | 모든 POST 에 CSRF 토큰 + Origin 검사, 로그아웃/추천도 POST |
| MySQL `PASSWORD()` 해시 | `password_hash()` (bcrypt), 예전 해시는 로그인 시 자동 교체 |
| 자동 로그인 쿠키 = md5(회원번호+시간) | 무작위 selector/validator, DB 에는 해시만 저장, 사용 때마다 교체 |
| 로그인 후 세션 ID 유지(세션 고정) | 로그인/로그아웃 시 `session_regenerate_id` |
| 무차별 대입 방어 없음 | 로그인·글 비밀번호 확인 실패 횟수 제한 (IP 기준) |
| 업로드 파일이 `data/` 아래에 원래 이름으로 저장되어 실행 가능 | 웹 루트 밖에 무작위 이름으로 저장, `download` 액션으로만 제공, 위험 확장자/이중 확장자 차단 |
| `download.php` 가 파일 경로로 리다이렉트 | 권한 확인 후 직접 전송, `Content-Disposition`, `nosniff`, CSP sandbox |
| 로그인 후 `s_url` 로 아무 곳에나 이동 (오픈 리다이렉트) | 같은 사이트 경로만 허용 |
| 비밀글: 같은 글타래에 아무 글이나 비밀번호가 맞으면 열람 | 해당 글 또는 원글의 비밀번호만 인정, 읽을 수 없는 비밀글에는 답글 불가 |
| 코멘트 삭제 시 다른 글의 코멘트 번호로 조작 가능 | 코멘트-글 번호 일치 확인 |
| `header_url` 로 임의 파일 include | 제거 (상단/하단 HTML 은 정화 후 출력) |
| 오류 시 MySQL 오류 메시지 노출 | 일반 메시지만 표시, 상세는 `storage/logs` 에 기록 |
| 보안 헤더 없음 | CSP, X-Frame-Options, nosniff, Referrer-Policy, HttpOnly/SameSite 쿠키 |
| 주민등록번호 수집 | 제거 |

## 기존 기능 대비

- 유지: 그룹/게시판/회원 관리, 권한(레벨 1~10), 카테고리, 공지, 답글(들여쓰기 순서 동일), 비밀글,
  코멘트, 첨부 2개, 링크 2개, 추천, 조회수, 검색/정렬, 금지어, IP 차단, 쪽지, 게시판 관리자, 최근 글
- 제거/대체: 우편번호 검색, 이미지 박스, 아이디/비밀번호 찾기(주민번호 기반),
  DB 백업/제거/세션 정리/게시물 추적/단체 메일(관리 도구는 mysqldump 등 서버 도구 사용), 현재 접속자 수
- 예전 주소 `zboard.php?id=..&no=..`, `view.php`, `write.php` 등은 새 주소로 자동 이동

## 테스트

```
php -S 127.0.0.1:8088 -t public          # 개발용
php tests/smoke_test.php http://127.0.0.1:8088 admin 관리자비밀번호
```
테스트 데이터를 남기므로 **테스트 DB 에서만** 실행하세요. 테스트 중에는 `app/config.php` 에 `'post_interval' => 0` 을 두면
연속 글쓰기 제한에 걸리지 않습니다.
