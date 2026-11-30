<!--
 - SPDX-FileCopyrightText: 2017 Nextcloud GmbH and Nextcloud contributors
 - SPDX-License-Identifier: AGPL-3.0-or-later
-->
# Changelog
All notable changes to this project will be documented in this file.

## 8.6.0

## What's Changed

### Added

* feat(audit_log): expand audit logging by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1271

### Fixed

* fix(settings): Read global settings as bool in provider settings by @Ivansss in https://github.com/nextcloud/user_saml/pull/1289
* fix(user-resolver): Reject empty UID before querying user backends by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1295

### Dependencies

* build(deps): bump dompurify from 3.4.16 to 3.4.17 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1265
* build(deps): bump fast-uri from 3.1.7 to 3.1.9 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1268
* build(deps): bump firebase/php-jwt from 7.2.1 to 7.2.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1290
* build(deps): bump fast-xml-parser from 5.7.1 to 5.12.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1285
* build(deps): bump onelogin/php-saml from 4.3.2 to 4.5.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1291
* build(deps): bump follow-redirects from 1.16.1 to 1.16.3 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1293

## 8.5.0

## What's Changed

### Added

* feat(support): Add section to system report by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1232

### Fixed

* fix(logout): Ensure we handle logout button correctly by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1235
* Fix SAML validation behind reverse proxy with webroot by @rodo6502 in https://github.com/nextcloud/user_saml/pull/1236
* fix: Use assertGroupMemberships also in the DAV plugin by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1264
* Limit size of SAML requests and response by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1263

### Dependencies

* fix(npm): Move some dependencies to dev dependencies by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1245
* build(deps): bump firebase/php-jwt from 7.1.0 to 7.2.1 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1241
* build(deps): bump source-map-js from 1.2.1 to 1.2.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1255
* build(deps): bump @vue/server-renderer and vue by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1258
* build(deps): bump postcss-selector-parser from 7.1.5 to 7.1.6 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1257
* build(deps): bump dompurify from 3.4.13 to 3.4.16 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1247
* build(deps): bump axios from 1.18.1 to 1.20.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1248
* build(deps): bump follow-redirects from 1.16.0 to 1.16.1 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1261

## 8.4.0

### Added

* Add support for Nextcloud 36
* feat(admin): Display list of available attributes by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1228

### Fixed

* fix: Use compatibility list when checking for timezone by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1229
* perf: Don't fetch all users from a group on login by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1231
* fix: return null when we can't create group, make sure home is not an empty string (Oracle) by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1230
* fix: Use strict mode with in_array
* Updated translations

### Dependencies

* build(deps): bump nanoid from 3.3.16 to 3.3.19 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1239
* build(deps): bump qs from 6.15.3 to 6.16.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1224
* build(deps): bump fast-uri from 3.1.5 to 3.1.7 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1223

## 8.3.1

### Added

* feat: Implement ISearchKnownUsersBackend by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1219
* fix: searching in groups by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1216

### Fixed

* fix: log spam by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1220

### Dependencies

* build(deps): bump postcss-selector-parser from 7.1.1 to 7.1.5 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1221

## 8.3.0

* Add support for Nextcloud 35

## 8.2.1

### Added

* feat: add release-relay.yml workflow by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1193
* feat(admin): Use FormBox in admin settings by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1195
* feat: Improve login particularly in case of no provisioning errors by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1210

### Fixed

* fix(AlternativeLoginProvider): Fix link to idp by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1196
* fix: Support for normal nc login form with multiple backends by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1198
* fix: Add missing settings when in env mode by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1209
* fix: Disable group backend when auto-provisining is on
* fix: Exclude own backend when checking if user exists

### Performance

* perf: Implement ISearchableGroupBackend by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1199

### Dependencies

* build(deps): bump axios from 1.16.0 to 1.18.1 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1186
* build(deps): bump immutable from 5.1.5 to 5.1.9 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1190
* build(deps): bump fast-uri from 3.1.2 to 3.1.4 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1192
* build(deps): bump dompurify from 3.4.11 to 3.4.12 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1191
* build(deps): bump postcss from 8.5.14 to 8.5.25 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1201
* build(deps): bump fast-uri from 3.1.4 to 3.1.5 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1203
* build(deps): bump dompurify from 3.4.12 to 3.4.13 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1205

## 8.2.0

### Added

* feat: Implement IAlternativeLoginProvider to provide login button in the normal nextcloud login form by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1176
* feat(login): Add option to login with normal NC login form  by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1180

### Performance

* perf: Implement IBatchMethodsBackend by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1161

### Other

* feat: Add ICreateNamedGroupBackend by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1172

### Dependencies
* build(deps-dev): bump guzzlehttp/guzzle from 7.12.3 to 7.13.1 in /tests/integration by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1175
* build(deps-dev): bump guzzlehttp/guzzle from 7.13.1 to 7.13.2 in /tests/integration by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1179

## 8.1.4

### Performance

* perf: Cache display name in getUserGroups by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1159
* feat: Implement ILimitAwareCountUsersBackend interface by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1158

### Dependencies

* build(deps-dev): bump guzzlehttp/guzzle from 7.10.6 to 7.12.3 in /tests/integration by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1163
* chore: Remove @nextcloud/cypress by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1164
* build(deps): Remove uuid and dockerode by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1166
* build(deps): bump qs from 6.14.2 to 6.15.3 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1165
* chore(deps): Remove babel by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1167

## 8.1.3

### Fixed

* fix: graceful handling when user_saml is enabled but no IdP is configured by @printminion-co in https://github.com/nextcloud/user_saml/pull/1138
* fix: Update display name in User object by @artonge in https://github.com/nextcloud/user_saml/pull/1137

### Dependencies

* build(deps): bump dompurify from 3.4.0 to 3.4.11 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1145
* build(deps-dev): bump vite from 7.3.2 to 7.3.5 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1148
* build(deps-dev): bump js-yaml from 4.1.1 to 4.2.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1149
* build(deps): bump form-data from 4.0.5 to 4.0.6 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1147
* build(deps): bump firebase/php-jwt from 7.0.5 to 7.1.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1150

## 8.1.2

### Fixed

* fix: Using user_saml at the same time as the guest application

## 8.1.1

### Fixed

* fix: Kerberos authentification by using `$_SERVER` instead of `$_ENV` by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1130

### Dependencies

* build(deps-dev): bump guzzlehttp/guzzle from 7.10.0 to 7.10.3 in /tests/integration by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1128
* build(deps-dev): bump nextcloud/coding-standard from 1.4.0 to 1.5.0 in /vendor-bin/cs-fixer by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1129

### Other

* test(kerberos): Reuse kerberos tests from server by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1130

## 8.1.0

### Added

* feat: Flexible matching between LDAP and SAML user ids by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1103
* feat: Add some hints when auth error happen by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1100

### Fixed

* fix: Chunk group migration by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1099
* fix: Handle unique constrainst exception related to the session data by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1102
* fix: Add comments that homepath is trusted by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1119

### Dependencies

* build(deps): bump protobufjs from 7.5.5 to 7.6.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1117
* build(deps): bump @protobufjs/utf8 from 1.1.0 to 1.1.1 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1113
* build(deps): bump postcss from 8.5.8 to 8.5.14 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1112
* build(deps): bump axios from 1.15.0 to 1.16.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1105
* build(deps): bump fast-xml-builder from 1.1.5 to 1.2.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1107
* build(deps): bump fast-uri from 3.1.0 to 3.1.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1108
* build(deps): bump onelogin/php-saml from 4.3.1 to 4.3.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1110
* build(deps-dev): bump tmp from 0.2.5 to 0.2.7 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1121
* build(deps-dev): bump symfony/yaml from 5.4.45 to 5.4.53 in /tests/integration by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1120

## 8.0.1

### Added

* Propagate exception from saml library to our logs by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1089

### Fixed

* Fix dialog button wording to be more understandable by @jancborchardt in https://github.com/nextcloud/user_saml/pull/1093
* Fix logout condition based on last error reason by @foerster-finsternis in https://github.com/nextcloud/user_saml/pull/1092
* Avoid redirecting to login with an incomplete configuration by @come-nc in https://github.com/nextcloud/user_saml/pull/1091

### Other

* docs: Add development setup steps to readme by @jancborchardt in https://github.com/nextcloud/user_saml/pull/1094

## 8.0.0

### Added

* drop support for NC 30 and 31; add support for upcoming NC 34 by @blizzz in https://github.com/nextcloud/user_saml/pull/1035
* Port admin settings to vue by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1047
* feat(settings): implement admin delegation for SSO & SAML authentication by @printminion-co in https://github.com/nextcloud/user_saml/pull/1053
* search disabled users by display name or email by @hweihwang in https://github.com/nextcloud/user_saml/pull/997

### Fixed

* fix: Use correct color for login screen text on dark background by @come-nc in https://github.com/nextcloud/user_saml/pull/1055
* fix: Cleanup DI in Application::boot by @come-nc in https://github.com/nextcloud/user_saml/pull/1060

### Dependencies

* build(deps): bump firebase/php-jwt from 7.0.3 to 7.0.4 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1057
* build(deps): bump firebase/php-jwt from 7.0.4 to 7.0.5 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1059
* build(deps): bump axios from 1.13.6 to 1.15.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1063
* build(deps): bump fast-xml-parser from 5.5.4 to 5.5.12 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1065
* build(deps): bump picomatch by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1064
* build(deps-dev): bump brace-expansion from 2.0.2 to 2.1.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1066
* build(deps-dev): bump vite from 7.3.1 to 7.3.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1067
* build(deps): bump lodash and @microsoft/api-extractor by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1068
* build(deps-dev): bump flatted from 3.4.1 to 3.4.2 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1070
* build(deps): bump yaml from 2.8.2 to 2.8.3 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1069
* build(deps): bump follow-redirects from 1.15.11 to 1.16.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1071
* build(deps): bump dompurify from 3.3.3 to 3.4.0 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1074
* build(deps): bump protobufjs from 7.5.4 to 7.5.5 by @dependabot[bot] in https://github.com/nextcloud/user_saml/pull/1075

### Other

* refactor(backend): Cleanup PHP code a bit by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1061
* refactor: Fix many psalm issues by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1003
* refactor: Use modern attribute instead of annotation by @CarlSchwan in https://github.com/nextcloud/user_saml/pull/1076

## 7.1.4

### Added
* [Feat: Add command to manually migrate groups from database (user_saml#1044)](https://github.com/nextcloud/user_saml/pull/1044)

### Fixed
* [Fix: Only set valid timezone values (user_saml#1049)](https://github.com/nextcloud/user_saml/pull/1049)

### Dependencies
* [Build\(deps\): bump firebase/php\-jwt from 7.0.2 to 7.0.3 (user_saml#1045)](https://github.com/nextcloud/user_saml/pull/1045)
* [Build\(deps\): bump robrichards/xmlseclibs from 3.1.4 to 3.1.5 (user_saml#1048)](https://github.com/nextcloud/user_saml/pull/1048)

### Other
* [Refactor: Port away from deprecated methods (user_saml#1046)](https://github.com/nextcloud/user_saml/pull/1046)


## 7.1.3

### Fixed

* [Fix HTML injection in SAML POST login (user_saml#1037)](https://github.com/nextcloud/user_saml/pull/1037)

## 7.1.2

### Fixed

* [Fix\(Session\): restore session data after cookie login (user_saml#1022)](https://github.com/nextcloud/user_saml/pull/1022)

### Dependencies

* [Build\(deps\): bump firebase/php\-jwt from 6.11.1 to 7.0.2 (user_saml#1024)](https://github.com/nextcloud/user_saml/pull/1024)

## 7.1.1

### Fixed

* [Fix\(settings\): Fix missing global attribute (user_saml#1002)](https://github.com/nextcloud/user_saml/pull/1002)

### Dependencies

* [Build\(deps\): bump robrichards/xmlseclibs from 3.1.3 to 3.1.4 (user_saml#1004)](https://github.com/nextcloud/user_saml/pull/1004)
* [Build\(deps\): bump onelogin/php\-saml from 4.3.0 to 4.3.1 (user_saml#1005)](https://github.com/nextcloud/user_saml/pull/1005)

## 7.1.0

### Added

* [Feat(deps): Add Nextcloud 33 support (user_saml#986)](https://github.com/nextcloud/user_saml/pull/986)

### Fixed

* [Fix(Users): add to, not overwrite, order by clause (user_saml#976)](https://github.com/nextcloud/user_saml/pull/976)
* [Fix(LDAP): lookup of AD users through objectGUID (user_saml#995)](https://github.com/nextcloud/user_saml/pull/995)

### Other

* [Chore(CI): Adjust testing matrix for Nextcloud 32 on master (user_saml#985)](https://github.com/nextcloud/user_saml/pull/985)
* [Chore(migration): Port away from deprecated IQueryBuilder::execute (user_saml#988)](https://github.com/nextcloud/user_saml/pull/988)
* [Chore(i18n):  Remove trailing space (user_saml#993)](https://github.com/nextcloud/user_saml/pull/993)

### Dependencies
* [Build(deps-dev): bump guzzlehttp/guzzle from 7.9.3 to 7.10.0 in /tests/integration (user_saml#983)](https://github.com/nextcloud/user_saml/pull/983)
* [Ci: Update github actions (user_saml#989)](https://github.com/nextcloud/user_saml/pull/989)

## 7.0.0

### Added

* [Feat: Initiate login to IdP via POST (user_saml#861)](https://github.com/nextcloud/user_saml/pull/861)
* [Feat: add saml:user:add command to pre-provision users (user_saml#962)](https://github.com/nextcloud/user_saml/pull/962)

### Removed

* [Drop support for NC 28+29, requires PHP >= 8.1, update deps, add rector (user_saml#950)](https://github.com/nextcloud/user_saml/pull/950)

### Fixed

* [Chore(i18n): Changed spelling of entity ID (user_saml#953)](https://github.com/nextcloud/user_saml/pull/953)
* [Fix(env-mode): accept multiple comma-separated groups (user_saml#954)](https://github.com/nextcloud/user_saml/pull/954)
* [Fix(Settings): do not fail badly on unknown keys (user_saml#955)](https://github.com/nextcloud/user_saml/pull/955)
* [Fix: do not show login options on env mode (there is just one) (user_saml#956)](https://github.com/nextcloud/user_saml/pull/956)
* [Fix(Resolver): replace iconv (user_saml#967)](https://github.com/nextcloud/user_saml/pull/967)

### Other

* [Chore(tests): Cleanup bootstrap.php to be forward-compatible (user_saml#961)](https://github.com/nextcloud/user_saml/pull/961)
* [Chore: update codeowners (user_saml#979)](https://github.com/nextcloud/user_saml/pull/979)

### Dependencies

* [Build(deps): bump onelogin/php-saml from 4.2.0 to 4.3.0 (user_saml#965)](https://github.com/nextcloud/user_saml/pull/965)
* [Build(deps-dev): bump nextcloud/coding-standard from 1.3.2 to 1.4.0 in /vendor-bin/cs-fixer (user_saml#971)](https://github.com/nextcloud/user_saml/pull/971)
* [Ci: update reuse.yml workflow from template (user_saml#972)](https://github.com/nextcloud/user_saml/pull/972)

## 6.6.0

### Added

* [Feat(keepEmptyGroups): Add app configuration parameter to keep empty groups (user_saml#911)](https://github.com/nextcloud/user_saml/pull/911)
* [Feat(settings): optional config option for sp entityId (user_saml#932)](https://github.com/nextcloud/user_saml/pull/932)

### Under the hood

* [Cleanup app bootstrap (user_saml#611)](https://github.com/nextcloud/user_saml/pull/611)
* [Fix: Register the dav plugin through an event listener (user_saml#943)](https://github.com/nextcloud/user_saml/pull/943)

## 6.5.0

### Added

* [Feat(deps): Add Nextcloud 32 support (user_saml#921)](https://github.com/nextcloud/user_saml/pull/921)

### Fixed

* [Fix(UI): set value to the require_provisioned_account option also in env mode (user_saml#916)](https://github.com/nextcloud/user_saml/pull/916)
* [Fix(GroupMigration): issue debug info on why a group is not being migrated (user_saml#923)](https://github.com/nextcloud/user_saml/pull/923)

### Dependencies

* [Build(deps): bump firebase/php-jwt from 6.10.2 to 6.11.0 (user_saml#924)](https://github.com/nextcloud/user_saml/pull/924)

### Under the hood

* [Chore(CI): Adjust testing matrix for Nextcloud 31 on master (user_saml#920)](https://github.com/nextcloud/user_saml/pull/920)
* [Ci(integration): also test against PHP 8.4 (user_saml#922)](https://github.com/nextcloud/user_saml/pull/922)

## 6.4.1

### Fixed

* [Handle LoginException when authenticating with Apache (user_saml#910)](https://github.com/nextcloud/user_saml/pull/910)

## 6.4.0

### Added

* [Feat(groups): add setting display name to group backend (user_saml#855)](https://github.com/nextcloud/user_saml/pull/855)
* [Feat(PassthroughParameters): Make it possible to pass through parameters to the SAML library (user_saml#901)](https://github.com/nextcloud/user_saml/pull/901)

### Fixed

* [Fix(settings): Fix settings name (user_saml#903)](https://github.com/nextcloud/user_saml/pull/903)
* [Fix(Controller): make redirectUrl optional (user_saml#905)](https://github.com/nextcloud/user_saml/pull/905)
* [Fix(UI): fix usage of $.ajax by going VanillaJS (user_saml#913)](https://github.com/nextcloud/user_saml/pull/913)

### Dependencies

* [Build(deps): bump firebase/php-jwt from 6.10.1 to 6.10.2 in /3rdparty (user_saml#908)](https://github.com/nextcloud/user_saml/pull/908)
* [Deps(php-saml): apply PHP 8.4 compat patch (user_saml#912)](https://github.com/nextcloud/user_saml/pull/912)

### Under the hood

* [Refactor: small adjustments not impacting functionalities (user_saml#896)](https://github.com/nextcloud/user_saml/pull/896)
* [Build(deps-dev): bump nextcloud/coding-standard from 1.3.1 to 1.3.2 (user_saml#899)](https://github.com/nextcloud/user_saml/pull/899)
* [Build(deps-dev): bump behat/behat from 3.14.0 to 3.15.0 in /tests/integration (user_saml#900)](https://github.com/nextcloud/user_saml/pull/900)* [Build(deps-dev): bump nextcloud/coding-standard from 1.3.1 to 1.3.2 (user_saml#899)](https://github.com/nextcloud/user_saml/pull/899)
* [Refactor: Apply code best practices PHP8+ (user_saml#907)](https://github.com/nextcloud/user_saml/pull/907)
* [Build(deps): cleanup composer (user_saml#909)](https://github.com/nextcloud/user_saml/pull/909)

## 6.3.0

### Added

* [Feat(deps): Add Nextcloud 31 support (user_saml#875)](https://github.com/nextcloud/user_saml/pull/875)
* [Migrate REUSE to toml format (user_saml#881)](https://github.com/nextcloud/user_saml/pull/881)
* [Fix: Add more logging to the saml/acs endpoint (user_saml#885)](https://github.com/nextcloud/user_saml/pull/885)
* [Fix: Log attribute updates (user_saml#886)](https://github.com/nextcloud/user_saml/pull/886)
* [Debug(Groups): log group handling upon login (user_saml#889)](https://github.com/nextcloud/user_saml/pull/889)

### Fixed

* [Fix: Fire UserChangedEvent only after change happened (user_saml#873)](https://github.com/nextcloud/user_saml/pull/873)
* [Fix(Groups): drop groups with mixed users from transition list (user_saml#888)](https://github.com/nextcloud/user_saml/pull/888)
* [Fix(command): Ensure that writeln() argument is string (user_saml#893)](https://github.com/nextcloud/user_saml/pull/893)

### Dependencies

* [Build(deps-dev): bump guzzlehttp/guzzle from 7.8.1 to 7.9.1 in /tests/integration (user_saml#868)](https://github.com/nextcloud/user_saml/pull/868)
* [Build(deps-dev): bump guzzlehttp/guzzle from 7.9.1 to 7.9.2 in /tests/integration (user_saml#869)](https://github.com/nextcloud/user_saml/pull/869)
* [Build(deps-dev): bump nextcloud/coding-standard from 1.2.1 to 1.2.3 (user_saml#878)](https://github.com/nextcloud/user_saml/pull/878)
* [Build(deps-dev): bump psalm/phar from 5.25.0 to 5.26.0 (user_saml#883)](https://github.com/nextcloud/user_saml/pull/883)
* [Build(deps-dev): bump psalm/phar from 5.26.0 to 5.26.1 (user_saml#884)](https://github.com/nextcloud/user_saml/pull/884)
* [Build(deps-dev): bump nextcloud/coding-standard from 1.2.3 to 1.3.1 (user_saml#891)](https://github.com/nextcloud/user_saml/pull/891)

### Other

* [Chore: update workflows from templates (user_saml#809)](https://github.com/nextcloud/user_saml/pull/809)
* [Chore(CI): Adjust testing matrix for Nextcloud 30 on master (user_saml#874)](https://github.com/nextcloud/user_saml/pull/874)

## 6.2.0

### Added

* [Feat(deps): Add Nextcloud 30 support (user_saml#827)](https://github.com/nextcloud/user_saml/pull/827)
* [Add SPDX header (user_saml#841)](https://github.com/nextcloud/user_saml/pull/841)

### Fixed

* [Fix: remove long-unused desktop option (user_saml#690)](https://github.com/nextcloud/user_saml/pull/690)
* [Fix(Groups): take other DB errors into consideration (user_saml#839)](https://github.com/nextcloud/user_saml/pull/839)
* [Feat: migrate from deprecated PublicEmitter to IEventDispatcher (user_saml#856)](https://github.com/nextcloud/user_saml/pull/856)
* [Fix(Groups): take over members during migration (user_saml#863)](https://github.com/nextcloud/user_saml/pull/863)
* [Perf(db): Avoid double querying (user_saml#834)](https://github.com/nextcloud/user_saml/pull/834)

### Dependencies

* [Build(deps): bump firebase/php-jwt from 6.8.1 to 6.10.0 in /3rdparty (user_saml#844)](https://github.com/nextcloud/user_saml/pull/844)
* [Build(deps): bump firebase/php-jwt from 6.10.0 to 6.10.1 in /3rdparty (user_saml#852)](https://github.com/nextcloud/user_saml/pull/852)
* [Build(deps): bump onelogin/php-saml from 4.1.0 to 4.2.0 in /3rdparty (user_saml#854)](https://github.com/nextcloud/user_saml/pull/854)

## 6.1.3

### Fixed

* [Fix(Login): do not advertise CHECK_PASSWORD capability (user_saml#829)](https://github.com/nextcloud/user_saml/pull/829)

## 6.1.2

### Fixed

* [Fix(UI): permanent labels for input elements (user_saml#816)](https://github.com/nextcloud/user_saml/pull/816)
* [Fix(UI): auth provider picker did not react (user_saml#817)](https://github.com/nextcloud/user_saml/pull/817)
* [Fix(User): load timezone handling related resources (user_saml#819)](https://github.com/nextcloud/user_saml/pull/819)
* [Fix(UI): readable login dropdown chooser on dark mode (user_saml#820)](https://github.com/nextcloud/user_saml/pull/820)

## 6.1.1

### Fixed

- [Fix: keep local groups when there is no group mapping set up (user_saml#806)](https://github.com/nextcloud/user_saml/pull/806)

## 6.1.0

### Added

- [Group backend and migration of original SAML groups created as local database groups (user_saml#622)](https://github.com/nextcloud/user_saml/pull/622)

### Fixed

- [Fix: Also create skeleton for users from environment based auth (user_saml#797)](https://github.com/nextcloud/user_saml/pull/797)

## 6.0.1

### Added 

- [Feat(dep): NC 29 comaptibility (user_saml#787)](https://github.com/nextcloud/user_saml/pull/787)

### Changed

- tranlsation updates
- [Refactor(Controller): read parameter only once (user_saml#788)](https://github.com/nextcloud/user_saml/pull/788)

## 6.0.0

### Added

- Added support for Nextcloud 28

### Removed

- Dropped support for Nextcloud 25-27

### Fixed

- do not hardcode IdP to 1 on redirect (#769)
- Implement IGetDisplayNameBackend (#771)
- Do not try to validate metadata for environment variable config (#774)
- remove deprecated event and class (#779)

## 5.2.2

### Fixed
- Fix validating SAML XML schemas (user_saml#754)

### Changed
- Dependency updates

## 5.2.1

### Fixed
- Avoid infinite redirection for disabled user (user_saml#717)
- Better distinguish admin sections (user_saml#730)
- Ensure $configurations is an array (user_saml#734)

### Changed
- Dependency updates

## 5.2.0

### Added
- MFA verification flag (user_saml#668)

### Changed
- L10n: Change to uppercase (user_saml#691)
- Bump to v5.2 and require at least NC 25 (user_saml#705)
- Extract idp from jwt in globalscale (user_saml#714)
- Dependency updates

## 5.1.2

### Fixed
- gently handle incoming SAML Logout Request when the session is missing

## 5.1.1

### Fixed
- Use session locking to be compatible with Nextcloud 25 during logout

## 5.1.0

### Added
- User filtering by group memberships

### Fixed
- fetching metadata with IdP id 1
- Spelling consolidation

## 5.0.3
### Fixed
- Fix signining in with multiple IdPs
- Do not show config chooser when operating in env mode
### Changed
- Various dependency updates

## 5.0.2
### Fixed
- Fix setup with only one idp by using 1 as default value in routes
- Fix executing meta data validation check after configuration change

## 5.0.1
### Fixed
- Direct login silently fails under some circumstances
- Mobile login shows regular web interfaces instead of Grant Access page
- Global checkboxes always unticked in SAML settings

## 5.0.0
### Changed
- store configurations in a separate database table, not appconfig

### Added
- occ commands for modifying SAML configurations

### Removed
- Ability to change SAML configuration with occ app-config, use the new occ commands instead

### Fixed
- Use effective uid for autoprovisioning new users
- Handle mobile login flow with direct=1
- Set proper relaystate url

## 4.1.1

### Added
- Add logging for SLO errors
- sanitize and test user id received from IdP, if original does not match
- Allow setting of "retrieveParametersFromServer

## 4.1.0
### Added
- Nextcloud 22 support

### Fixed
- logins with base64 resembling UIDs

## 4.0.0
### Removed
- Nextcloud <21 support

## 3.3.3
### Added
- Possibility to add custom direct login message

## 3.3.2
### Added
- Possible url for SLO response

### Fixed
- Fix login flow support yet again
- Buton colors
- Translations
- Fixed provisioning users from encoded uids
- Fix missing IDP variable

## 3.3.1
### Fixed
- 21 suport
- login flow support with strict cookies

## 3.1.2
### Fixed
- 19 support. This was broken due to stricter cookies

## 3.0.1
### Added
- Add setting to specify a different signature algorithm #401

### Changed
- translation updates

## 3.0.0
### Changed
- fixed login with chrome browser #379
- translation updates
- Make 19 compatible #380

## 2.4.0
### Added
- IdP initiated logout

### Fixed
- No password confirmation for passwordless users
- Handle exceptions more graceful (prevent app from disabling)
- Desktop client login failing in some cases

## 2.3.1
### Fixed
- name id format is set per provider

## 2.3.0

### Added
- Ability to specify nameformat when configuring IdPs
- Properly set the timezone

### Changed
- Also search for diplayname and email in backend
- Bumped onelogin/php-saml to 3.1.1
- Updated translations

### Fixed
- Catch exception so app does not get disabled on random PUT requests

## 2.2.0

### Changed

- Update dependencies for PHP 7.3 compatibility
- Ready for Nextcloud 16
- improve logging


## 2.1.1

### Changed

- sort IDP's alphabetical
- improved documentation in UI, add hint for direct login URL

### Fixed

- create skeleton files if SAML is used in combination with LDAP

## 2.1.0

### Changed

- add attribute mapping for the users home directory when creating a new user
- use a combobox to select the IDP on login when more then 4 IDPs are configured
- improved debug logging and in case of errors
- Add sabredav plugin to register environment auth for dav requests

### Fixed

- remove trailing and leading spaces on settings
- adjust login page to the theme

## 2.0.0

### Changed

- update to upstream php-saml 3.0 (upstream library) which removes the mcrypt dependency
- Improve SAML behaviour in a Global Scale setup


## 1.7.0

### Changed

- many small changes/fixes to make SAML work in a Global Scale setup

## 1.6.2

### Changed

- Add reset button to start over with the configuration
- Show default login screen until SSO is configured
- updated translations

### Fixed

- small fixes

## 1.6.1

### Fixed

- internal version number

## 1.6.0

### Changed

- Allow multiple IDP's
- Add attribute mapping for groups

## 1.5.0

### Changed

- add attribute mapping for the users quota
- add option to use the local user back-end (and LDAP) in parallel to SAML

### Fixed

- fix redirect loop in case a user was disabled
- query LDAP for user data during auto-provisioning in case "Only allow authentication if an account is existent on some other backend" is enabled

## 1.4.2

- update display name in accounts table correctly
- improve error messages and logging

## 1.4.0

### Fixed

- Spelling mistakes
- Keep displayname after login
- Fix compatibility with reverse proxies
- Set last login after successful login operation
- SLO support
- Hide attribute mapping until a type is selected

## 1.3.2

### Added

- Added sample screenshots
