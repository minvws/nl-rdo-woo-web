*** Comments ***
# robocop: off=too-many-arguments,no-suite-variable


*** Settings ***
Documentation       Tests that focus on the access control within the Balie.
...                 Split into AccessControl.robot and AccessControlDossiers.robot to keep
...                 individual pabot suites balanced. "Dossiers" and "Documents" stay together
...                 in AccessControlDossiers.robot -- the latter needs a dossier the former creates.
Library             String
Library             Browser
Library             DebugLibrary
Library             OTP
Resource            ../../resources/AccessControl.resource
Resource            ../../resources/Departments.resource
Resource            ../../resources/Inquiry.resource
Resource            ../../resources/Setup.resource
Resource            ../../resources/Subjects.resource
Resource            ../../resources/WooDecision.resource
Suite Setup         Suite Setup
Suite Teardown      Close Browser
Test Teardown       Run Keyword If Test Failed  No-Click Logout
Test Tags           ci  accesscontrol


*** Variables ***
${DEPARTMENT_WITHOUT_ORGANISATION} =  E2E-AC-NO-ORG


*** Test Cases ***
Users
  [Template]  Verify Permissions On Users
  # ${role}  ${create}  ${read}  ${update}  ${delete}  ${organisation_only}
  tenant_admin  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${FALSE}
  organisation_admin  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}
  dossier_admin  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}
  content_admin  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}

Tenant Admin
  [Template]  Verify Permissions On Tenant Admin
  # ${role}  ${update}
  tenant_admin  ${TRUE}
  organisation_admin  ${FALSE}

Tenant Admin Can Filter Users On Organisation And Role
  Login Admin With Role  tenant_admin
  Filter Users  search=${TO1_TENANT_ADMIN}  organisation=Alleen sitebrede rollen
  User Is Listed  ${TO1_TENANT_ADMIN}
  Filter Users  search=${MIXED_ROLE_USER}  organisation=Alleen sitebrede rollen
  User Is Not Listed  ${MIXED_ROLE_USER}
  Filter Users  search=${TO1_TENANT_ADMIN}  organisation=Test Org 1
  User Is Not Listed  ${TO1_TENANT_ADMIN}
  Filter Users  search=${MIXED_ROLE_USER}  organisation=E2E Test Organisation
  User Is Listed  ${MIXED_ROLE_USER}
  Filter Users  search=${MIXED_ROLE_USER}  role=ROLE_CONTENT_ADMIN
  User Is Listed  ${MIXED_ROLE_USER}
  Filter Users  search=${MIXED_ROLE_USER}  role=ROLE_TENANT_ADMIN
  User Is Not Listed  ${MIXED_ROLE_USER}
  No-Click Logout

Organisation Admin Cannot Assign Sitewide Roles
  Login Admin With Role  organisation_admin
  Click Access Control
  Click  //*[@data-e2e-name="create-user"]
  Get Element Count  //input[@value="ROLE_TENANT_ADMIN"]  should be  0
  Get Element Count  //input[@value="ROLE_CONTENT_ADMIN"]  should be  0
  Get Element Count  //input[@value="ROLE_PLATFORM_ADMIN"]  should be  0
  Get Element Count  //input[@value="ROLE_DOSSIER_ADMIN"]  should be  1
  Get Element States  id=user_create_form_organisation  contains  disabled
  No-Click Logout

Organisation Admin Can View But Not Modify User With Sitewide Role
  Login Admin With Role  organisation_admin
  Select User  ${MIXED_ROLE_USER}
  Get Element Count  //*[@data-e2e-name="alert"][contains(.,'Deze gebruiker heeft een sitebrede rol')]  should be  1
  Get Text  //*[@data-e2e-name="sitewide-role"]  contains  Contentbeheerder
  Get Text  //*[@data-e2e-name="organisation-role"]  contains  Alleen lezen
  Get Element Count  id=user_info_form_name  should be  0
  Get Element Count  //input[@type="checkbox"]  should be  0
  Get Element Count  id=user_info_form_submit  should be  0
  Get Element Count  id=disable_user_form_submit  should be  0
  Get Element Count  //*[@data-e2e-name="password-reset-button"]  should be  0
  Get Element Count  //*[@data-e2e-name="2fa-reset-button"]  should be  0
  No-Click Logout

Tenant Admin Can Modify User With Sitewide Role
  Login Admin With Role  tenant_admin
  Select User  ${MIXED_ROLE_USER}
  Get Element Count  //*[@data-e2e-name="alert"][contains(.,'Deze gebruiker heeft een sitebrede rol')]  should be  0
  Get Checkbox State  //input[@value="ROLE_CONTENT_ADMIN"]  ==  checked
  Get Checkbox State  //input[@value="ROLE_VIEW_ACCESS"]  ==  checked
  Get Element States  id=user_info_form_submit  contains  attached
  Get Element States  id=disable_user_form_submit  contains  attached
  No-Click Logout

Departments
  [Template]  Verify Permissions On Departments
  # ${role}  ${create}  ${read}  ${update}
  tenant_admin  ${TRUE}  ${TRUE}  ${TRUE}
  organisation_admin  ${FALSE}  ${TRUE}  ${FALSE}
  dossier_admin  ${FALSE}  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}  ${FALSE}
  content_admin  ${FALSE}  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${FALSE}

Department Landingpages
  [Documentation]  The order of execution is important here, the tenant admin should go first so the org admin sees the edit link.
  [Template]  Verify Permissions On Department Landingpages
  # ${role}  ${update}  ${organisation_only}
  tenant_admin  ${TRUE}  ${FALSE}
  organisation_admin  ${TRUE}  ${TRUE}
  dossier_admin  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}
  content_admin  ${TRUE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}

Subjects
  [Template]  Verify Permissions On Subjects
  # ${role}  ${create}  ${read}  ${update}
  tenant_admin  ${TRUE}  ${TRUE}  ${TRUE}
  organisation_admin  ${TRUE}  ${TRUE}  ${TRUE}
  dossier_admin  ${FALSE}  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}  ${FALSE}
  content_admin  ${FALSE}  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${FALSE}

Organisations
  [Template]  Verify Permissions On Organisations
  # ${role}  ${create}  ${read}  ${update}
  tenant_admin  ${TRUE}  ${TRUE}  ${TRUE}
  organisation_admin  ${FALSE}  ${FALSE}  ${FALSE}
  dossier_admin  ${FALSE}  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}  ${FALSE}
  content_admin  ${FALSE}  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${FALSE}

Content Pages
  [Template]  Verify Permissions On Content Pages
  # ${role}  ${read}  ${update}
  tenant_admin  ${FALSE}  ${FALSE}
  content_admin  ${TRUE}  ${TRUE}
  organisation_admin  ${FALSE}  ${FALSE}
  dossier_admin  ${FALSE}  ${FALSE}
  view_access  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}

Content Admin Cannot Open Admin Pages
  Login Admin With Role  content_admin
  Menu Does Not Contain Item With E2E Name  nav-publications
  Go To  ${URL_ADMIN}/elastic
  Verify Page Error  403
  No-Click Logout


*** Keywords ***
Suite Setup
  Suite Setup Generic
  Login Admin
  Create New Organisation  Test Org 1  E2E Test Department 1  TESTORG1
  ${to1_tenant_admin} =  Create Test User  organisation=Test Org 1  role=tenant_admin
  VAR  ${TO1_TENANT_ADMIN} =  ${to1_tenant_admin}  scope=suite
  Create Test User  organisation=E2E Test Organisation  role=tenant_admin
  Create Test User  organisation=E2E Test Organisation  role=organisation_admin
  Create Test User  organisation=E2E Test Organisation  role=dossier_admin
  Create Test User  organisation=E2E Test Organisation  role=view_access
  Create Test User  organisation=E2E Test Organisation  role=content_admin
  Create Test User  organisation=E2E Test Organisation  role=platform_admin
  Create Department Without Organisation If Missing
  Create Mixed Role User

Create Department Without Organisation If Missing
  Login Admin
  Click Departments
  ${already_exists} =  Get Element Count
  ...  //*[@data-e2e-name="departments-table"]//td[normalize-space()='${DEPARTMENT_WITHOUT_ORGANISATION}']
  IF  not ${already_exists}
    Create New Department
    ...  name=E2E Access Control Department Without Organisation
    ...  short_tag=${DEPARTMENT_WITHOUT_ORGANISATION}
    ...  slug=e2eacnoorg
  END

Create Mixed Role User
  [Documentation]  Creates a user with both an organisation role (view_access) and a sitewide role (content_admin).
  Login Admin
  Click Access Control
  ${name} =  Create New User
  ...  view_access
  ...  E2E Test Organisation
  ...  change_temp_password=${FALSE}
  ...  store_creds=${FALSE}
  VAR  ${MIXED_ROLE_USER} =  ${name}_mixed  scope=suite
  Edit User  ${name}  ${MIXED_ROLE_USER}  content_admin
  No-Click Logout

Verify Permissions On Users
  [Arguments]  ${role}  ${create}  ${read}  ${update}  ${delete}  ${organisation_only}
  Login Admin With Role  ${role}
  IF  not ${read}
    Menu Does Not Contain Item With E2E Name  nav-access-control
  ELSE
    IF  ${create} and ${update} and ${delete}
      Click Access Control
      ${test_username} =  Create New User  view_access  E2E Test Organisation  change_temp_password=${False}  store_creds=${FALSE}
      ${new_username} =  Catenate  ${test_username}_edit
      Click Access Control
      Edit User  ${test_username}  ${new_username}  dossier_admin
      Deactivate User  ${new_username}
    END
    IF  ${organisation_only}
      User List Does Not Contain Users From The Other Organisation
    END
  END
  No-Click Logout

Menu Does Not Contain Item With E2E Name
  [Arguments]  ${e2e_name}
  Get Element Count  //*[@data-e2e-name="main-nav"]//*[@data-e2e-name="${e2e_name}"]  should be  0

User List Does Not Contain Users From The Other Organisation
  [Documentation]  The organisation filter is locked and every listed user has a role in the own organisation.
  Click Access Control
  Get Element States  id=organisation  contains  disabled
  Get Selected Options  id=organisation  label  ==  E2E Test Organisation
  Get Element Count
  ...  //*[@data-e2e-name="user-table"]//tbody/tr/td[1][normalize-space()!='E2E Test Organisation']
  ...  should be  0
  Filter Users  search=${TO1_TENANT_ADMIN}
  User Is Not Listed  ${TO1_TENANT_ADMIN}

Verify Permissions On Tenant Admin
  [Arguments]  ${role}  ${update}
  Login Admin With Role  ${role}
  IF  ${update}
    Select User  ${TO1_TENANT_ADMIN}
    Get Element States  id=disable_user_form_submit  contains  attached
  ELSE
    # Organisation admins can't filter on sitewide users, and tenant admins don't appear in their list
    Get Element Count  //select[@id="organisation"]/option[@value="sitewide"]  should be  0
    Filter Users  role=ROLE_TENANT_ADMIN
    Get Element Count  //*[@data-e2e-name="user-table"]  should be  0
  END
  No-Click Logout

Verify Permissions On Departments
  [Arguments]  ${role}  ${create}  ${read}  ${update}
  Login Admin With Role  ${role}
  IF  not ${read}
    Menu Does Not Contain Item With E2E Name  nav-departments
  ELSE
    IF  ${create} and ${update}
      Click Departments
      ${short_tag} =  Create New Department
      Update Department  ${short_tag}
    END
  END
  No-Click Logout

Verify Permissions On Department Landingpages
  [Arguments]  ${role}  ${update}  ${organisation_only}
  Login Admin With Role  ${role}
  IF  not ${update}
    Menu Does Not Contain Item With E2E Name  nav-departments
    Menu Does Not Contain Item With E2E Name  nav-department-landing-pages
  ELSE IF  '${role}' == 'content_admin'
    Verify Content Admin Can Edit Landing Pages Of All Departments
  ELSE
    Click Departments
    IF  ${organisation_only}
      Get Element Count  //*[@data-e2e-name="departments-table"]/tbody/tr  should be  2
      Click Edit Department Landingpage  E2E-DEP1
      Click Submit Department Landingpage
    ELSE
      Get Element Count  //*[@data-e2e-name="departments-table"]/tbody/tr  should not be  1
      Update Department
      ...  short_tag=E2E-DEP1
      ...  updated_name=E2E Test Department 1
      ...  updated_short_tag=E2E-DEP1
      ...  updated_slug=e2edep1
      ...  visible_public=${TRUE}
    END
  END
  No-Click Logout

Verify Content Admin Can Edit Landing Pages Of All Departments
  Menu Does Not Contain Item With E2E Name  nav-departments
  Click Department Landing Pages
  Get Text  //main[@id="inhoud"]//h1  should be  Landingspagina's
  # This department belongs to no organisation, so not to the content admin's organisation either
  Landing Pages Overview Should Contain Department  ${DEPARTMENT_WITHOUT_ORGANISATION}
  Click Edit Landing Page In Overview  ${DEPARTMENT_WITHOUT_ORGANISATION}
  Fill Text  //*[@id="department_landing_page_landingpage_title"]  Landingspagina zonder organisatie
  Click Submit Department Landingpage
  Success Alert Is Visible  De landingspagina is aangepast.
  Get Url  $=  /balie/landingpages
  Go To  ${URL_ADMIN}/bestuursorganen
  Verify Page Error  403

Verify Permissions On Subjects
  [Arguments]  ${role}  ${create}  ${read}  ${update}
  Login Admin With Role  ${role}
  IF  not ${read}
    Menu Does Not Contain Item With E2E Name  nav-subjects
  ELSE
    IF  ${create} and ${update}
      Click Subjects
      ${name} =  Create New Subject
      Update Subject  ${name}
    END
  END
  No-Click Logout

Verify Permissions On Organisations
  [Arguments]  ${role}  ${create}  ${read}  ${update}
  Login Admin With Role  ${role}
  IF  not ${read}
    Organisation Selector Should Not Be Available
  ELSE
    IF  ${create} and ${update}
      ${prefix}  ${_} =  Create New Organisation
      Update Organisation  ${prefix}
    END
  END
  No-Click Logout
  # Delete wordt niet gebruikt, wel in matrix

Verify Permissions On Content Pages
  [Arguments]  ${role}  ${read}  ${update}
  Login Admin With Role  ${role}
  IF  not ${read}
    Menu Does Not Contain Item With E2E Name  nav-content-pages
    Go To  ${URL_ADMIN}/content-pages
    Verify Page Error  403
  ELSE
    Click  //*[@data-e2e-name="nav-content-pages"]
    Get Text  //main[@id="inhoud"]//h1  should be  Contentpagina's
    IF  ${update}
      # Saves without changes, so the ContentPages suite running in parallel is not affected
      Click  //*[@data-e2e-name="content-page-edit"][contains(@href,'balie-contact')]
      Click  //*[@id="content_page_submit"]
      Success Alert Is Visible  De content is aangepast
    END
  END
  No-Click Logout
