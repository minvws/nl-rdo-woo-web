*** Comments ***
# robocop: off=too-many-arguments,too-long-keyword


*** Settings ***
Documentation       Dossier/inquiry/admin-page access control tests, split out of AccessControl.robot
...                 to keep individual pabot suites balanced. "Documents" needs a dossier that
...                 "Dossiers" creates, so those two stay together and in order in this file.
...                 Doesn't create the fixed-name "Test Org 1" organisation used by
...                 AccessControl.robot's "Tenant Admin" test -- not needed here, and creating it
...                 from two suites at once would race.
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


*** Test Cases ***
Inquiries
  [Template]  Verify Permissions On Inquiries
  # ${role}  ${create}  ${read}  ${administration}  ${dataset}
  tenant_admin  ${TRUE}  ${TRUE}  ${FALSE}
  # organisation_admin  ${TRUE}  ${TRUE}  ${FALSE}  # Organisation admins cannot read dossiers, so they can't find any to link.
  dossier_admin  ${TRUE}  ${TRUE}  ${FALSE}
  view_access  ${FALSE}  ${TRUE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${TRUE}

Dossiers
  [Template]  Verify Permissions On Dossiers
  # ${role}  ${create}  ${read}  ${update}  ${delete}  ${published_dossiers}  ${unpublished_dossiers}  ${administration}
  dossier_admin  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${FALSE}  ${TRUE}  ${FALSE}
  view_access  ${FALSE}  ${TRUE}  ${FALSE}  ${FALSE}  ${TRUE}  ${TRUE}  ${FALSE}
  tenant_admin  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${TRUE}  ${FALSE}
  organisation_admin  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}
  platform_admin  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${FALSE}  ${TRUE}

Documents
  [Documentation]  Note this test does need one dossier, so don't run it individually
  [Template]  Verify Permissions On Documents
  # ${role}  ${update}
  dossier_admin  ${TRUE}
  view_access  ${FALSE}
  tenant_admin  ${TRUE}

Platform Admin Can Only Open Platform Admin Pages
  Login Admin With Role  platform_admin
  Menu Does Not Contain Item With E2E Name  nav-publications
  Menu Does Not Contain Item With E2E Name  nav-access-control
  Go To  ${URL_ADMIN}/admin/dossiers/downloads
  Get Text  //*[@data-e2e-name="page-title"]  should be  Downloadarchieven: overzicht
  Go To  ${URL_ADMIN}/data-checks
  Get Text  //main[@id="inhoud"]//h1  should be  Datacontroles
  Go To  ${URL_ADMIN}/dossiers
  Verify Page Error  403
  Go To  ${URL_ADMIN}/gebruikers
  Verify Page Error  403
  No-Click Logout

Platform Admin Has No Delete Action On A Dossier
  [Documentation]  Note this test does need one dossier, so don't run it individually
  [Template]  Verify Delete Action In Dossier Administration
  # ${role}  ${delete}
  platform_admin  ${FALSE}

Platform Admin Can Execute An Action On A Dossier
  [Documentation]  Note this test does need one dossier, so don't run it individually
  Login Admin With Role  platform_admin
  Open Dossier Administration  ${DOSSIER_REFERENCE}
  Select Options By  //select[contains(@name,'[action]')]  value  index
  Click With CSRF Retry  //main[@id="inhoud"]//form//button[@type="submit"]
  Success Alert Is Visible  De actie wordt nu op de achtergrond uitgevoerd
  No-Click Logout

Platform Admin Can Open A Dossier From The Download Archives
  [Documentation]  Note this test does need one public decision, so don't run it individually
  Login Admin With Role  platform_admin
  Go To  ${URL_ADMIN}/admin/dossiers/downloads
  VAR  ${first_dossier_link} =  (//main[@id="inhoud"]//table/tbody/tr/td[1]/a)[1]
  ${dossier_number} =  Get Text  ${first_dossier_link}
  Click  ${first_dossier_link}
  Get Text  //*[@data-e2e-name="page-title"]  should be  ${dossier_number}
  Get Url  contains  /balie/admin/dossiers/
  No-Click Logout

Platform Admin Can Open An Inquiry In The Inquiry Administration
  [Documentation]  Note this test does need an inquiry that "Inquiries" creates, so don't run it individually
  Login Admin With Role  platform_admin
  Go To  ${URL_ADMIN}/admin/inquiry
  Click  //main[@id="inhoud"]//a[contains(.,'${INQUIRY_CASE_ID}')]
  Get Text  //*[@data-e2e-name="page-title"]  should be  ${INQUIRY_CASE_ID}
  Get Element Count  //select[contains(@name,'[action]')]  should be  1
  No-Click Logout

Statistics
  [Template]  Verify Permissions On Statistics
  # ${role}  ${read}
  tenant_admin  ${FALSE}
  platform_admin  ${TRUE}
  organisation_admin  ${FALSE}
  dossier_admin  ${FALSE}
  view_access  ${FALSE}

Elastic
  [Template]  Verify Permissions On Elastic
  # ${role}  ${read}
  tenant_admin  ${FALSE}
  platform_admin  ${TRUE}
  organisation_admin  ${FALSE}
  dossier_admin  ${FALSE}
  view_access  ${FALSE}

Deactivation Should Logout A User And Prevent Login
  [Documentation]  Deactivate a logged in user and verify that access is immediately revoked.
  Login Admin With Role  organisation_admin
  ${user1} =  Get Current Logged In Username
  ${context1} =  Get Current Context
  New Context
  New Page
  Login Admin With Role  tenant_admin
  Select Organisation  E2E Test Organisation
  Click Access Control
  Deactivate User  ${user1}
  Switch Context  ${context1}
  Click Departments
  Verify Page Error  403
  # Now try logging in with the deactivated account
  No-Click Logout
  Go To Admin
  ${email}  ${password}  ${_} =  Get Admin Credential Variables  organisation_admin
  Fill Text  id=inputEmail  ${email}
  Fill Text  id=inputPassword  ${password}
  Click  //*[@data-e2e-name="login"]
  Get Text  //*[@data-e2e-name="login-error"]  contains  Dit account is gedeactiveerd


*** Keywords ***
Suite Setup
  Suite Setup Generic
  Login Admin
  Create Test User  organisation=E2E Test Organisation  role=tenant_admin
  Create Test User  organisation=E2E Test Organisation  role=organisation_admin
  Create Test User  organisation=E2E Test Organisation  role=dossier_admin
  Create Test User  organisation=E2E Test Organisation  role=view_access
  Create Test User  organisation=E2E Test Organisation  role=platform_admin

Menu Does Not Contain Item With E2E Name
  [Arguments]  ${e2e_name}
  Get Element Count  //*[@data-e2e-name="main-nav"]//*[@data-e2e-name="${e2e_name}"]  should be  0

Verify Permissions On Inquiries
  [Arguments]
  ...  ${role}
  ...  ${create}
  ...  ${read}
  ...  ${administration}
  Login Admin  # as default admin user who may create dossiers
  Select Organisation  organisation=E2E Test Organisation
  Click Publications
  Publish Generated Test WooDecision
  ${case_id} =  FakerLibrary.Uuid 4
  Publish Generated Test WooDecision  case_id=${case_id}
  VAR  ${INQUIRY_CASE_ID} =  ${case_id}  scope=suite
  Login Admin With Role  ${role}
  IF  ${read} and ${create}
    Select Organisation  organisation=E2E Test Organisation
    Click Inquiries
    Click Manual Inquiry Linking
    Wait For Elements State  id=inquiry_link_documents_form_upload  attached
    Click Inquiries
    Open Inquiry  ${case_id}
  END
  Go To  ${URL_ADMIN}/admin/inquiry
  IF  not ${administration}
    Verify Page Error  403
  ELSE
    Get Text  //*[@data-e2e-name="page-title"]  should be  Acties op zaken
  END
  No-Click Logout

Verify Permissions On Dossiers
  [Arguments]
  ...  ${role}
  ...  ${create}
  ...  ${read}
  ...  ${update}
  ...  ${delete}
  ...  ${published_dossiers}
  ...  ${unpublished_dossiers}
  ...  ${administration}
  Login Admin With Role  ${role}
  IF  not ${read}
    Menu Does Not Contain Item With E2E Name  nav-publications
  ELSE
    IF  ${create}
      Click Publications
      Select Organisation  organisation=E2E Test Organisation
      Publish Generated Test WooDecision  publication_status=Gepubliceerd
      VAR  ${dossier_reference_published} =  ${DOSSIER_REFERENCE}
      Publish Generated Test WooDecision  publication_status=Concept
      VAR  ${dossier_reference_unpublished} =  ${DOSSIER_REFERENCE}
      IF  ${published_dossiers}
        IF  ${update}
          Can Update A Dossier  ${dossier_reference_published}
        ELSE
          Can Not Update A Dossier  ${dossier_reference_published}
        END
        IF  ${delete}  Can Not Delete A Dossier  ${dossier_reference_published}
      END
      IF  ${unpublished_dossiers}
        IF  ${update}
          Can Update A Dossier  ${dossier_reference_unpublished}
        ELSE
          Can Not Update A Dossier  ${dossier_reference_unpublished}
        END
        IF  ${delete}
          Can Delete A Dossier  ${dossier_reference_unpublished}
        ELSE
          Can Not Delete A Dossier  ${dossier_reference_unpublished}
        END
      END
    END
  END
  Go To  ${URL_ADMIN}/admin/dossiers
  IF  not ${administration}
    Verify Page Error  403
  ELSE
    Get Text  //*[@data-e2e-name="page-title"]  should be  Acties op publicaties
  END
  No-Click Logout

Verify Delete Action In Dossier Administration
  [Arguments]  ${role}  ${delete}
  Login Admin With Role  ${role}
  Open Dossier Administration  ${DOSSIER_REFERENCE}
  # The other actions prove that the form is shown, so a missing delete action is not a page error
  Get Element Count  //select[contains(@name,'[action]')]/option[@value="index"]  should be  1
  ${expected_count} =  Evaluate  int(${delete})
  Get Element Count  //select[contains(@name,'[action]')]/option[@value="delete"]  should be  ${expected_count}
  No-Click Logout

Open Dossier Administration
  [Arguments]  ${dossier_reference}
  Go To  ${URL_ADMIN}/admin/dossiers
  ${reference_lower} =  Convert To Lower Case  ${dossier_reference}
  Click  //main[@id="inhoud"]//a[contains(@href,'${reference_lower}')]

Verify Permissions On Documents
  [Arguments]
  ...  ${role}
  ...  ${update}
  Login Admin With Role  ${role}
  Select Organisation  organisation=E2E Test Organisation
  Click Publications
  Select First Public Woo Decision
  IF  ${update}
    Click Documents Edit
  ELSE
    Documents Edit Button Should Not Exist
  END
  No-Click Logout

Verify Permissions On Statistics
  [Arguments]  ${role}  ${read}
  Login Admin With Role  ${role}
  Go To  ${URL_ADMIN}/stats
  IF  not ${read}
    Verify Page Error  403
  ELSE
    Get Text  //main[@id="inhoud"]//h1  contains  Statistieken & Monitoring
  END
  No-Click Logout
  # Alles behalve read is used

Verify Permissions On Elastic
  [Arguments]  ${role}  ${read}
  Login Admin With Role  ${role}
  Go To  ${URL_ADMIN}/elastic
  IF  not ${read}
    Verify Page Error  403
  ELSE
    Get Text  //main[@id="inhoud"]//h1  contains  Elasticsearch beheer
  END
  No-Click Logout
  # Alles behalve read is used

Get Current Context
  ${current_context} =  Get Context IDs  ACTIVE  ACTIVE
  RETURN  ${current_context}[0]
