*** Comments ***
# robocop: off=no-suite-variable


*** Settings ***
Documentation       Resource file containing custom keywords for Toegangsbeheer in the Balie.
Library             String
Library             ${CURDIR}/../libraries/QR.py
Library             Browser
Library             DebugLibrary
Resource            Admin.resource
Resource            Dossier.resource
Resource            Organisations.resource


*** Keywords ***
Click Access Control
  Click  //*[@data-e2e-name="nav-access-control"]

Create New User
  [Documentation]  Creates the user, logs in once to change the temp password and saves the credentials
  ...  in suite vars.
  [Arguments]  ${role}  ${organisation}  ${change_temp_password}=${TRUE}  ${store_creds}=${TRUE}
  ${unique_id} =  Generate Random String  3  [NUMBERS][UPPER]
  ${unique_id} =  Convert To Lower Case  ${unique_id}
  VAR  ${name} =  ${role}_${unique_id}
  VAR  ${email} =  ${role}_${unique_id}@test.email
  Click  //*[@data-e2e-name="create-user"]
  Fill Text  id=user_create_form_name  ${name}
  Check Checkbox  //input[@value="ROLE_${role.upper()}"]
  ${org_states} =  Get Element States  id=user_create_form_organisation
  IF  'disabled' in ${org_states}
    # Organisation admins can only create users in their own organisation
    Get Selected Options  id=user_create_form_organisation  text  ==  ${organisation}
  ELSE
    Select Options By  id=user_create_form_organisation  text  ${organisation}
  END
  Fill Text  id=user_create_form_email  ${email}
  Click  id=user_create_form_submit
  Wait For Elements State  //*[@id="user_create_form_email-error"]  detached  timeout=1s
  Get Text  //*[@data-e2e-name="user-info"]  contains  Het account is aangemaakt
  Click  //*[@data-e2e-name="download-instructions"]
  ${password} =  Get Text  //*[@data-e2e-name="user-password"]
  ${otp_secret} =  Parse QR And Return OTP Code
  # Now we login once to change the temp password
  IF  ${change_temp_password}
    Click  xpath=//*[@data-e2e-name="logout-link"]
    ${password} =  Login Admin  ${email}  ${password}  ${otp_secret}
    Click  xpath=//*[@data-e2e-name="logout-link"]
  END
  IF  ${store_creds}
    VAR  ${${ROLE}_EMAIL} =  ${email}  scope=suite
    VAR  ${${ROLE}_PASSWORD} =  ${password}  scope=suite
    VAR  ${${ROLE}_OTP} =  ${otp_secret}  scope=suite
  END
  RETURN  ${name}

Parse QR And Return OTP Code
  [Documentation]  Parse the QR that is generated after creating a new user and returns it
  ${img_path} =  Take Screenshot  qr  id=QR-code  fileType=jpeg
  ${qr_str} =  Read QR Img  ${img_path}
  ${otp_code_new_user} =  Get Regexp Matches  ${qr_str}  [A-Z0-9]{52}
  RETURN  ${otp_code_new_user}[0]

Edit User
  [Arguments]  ${username}  ${new_username}  ${extra_role}
  Select User  ${username}
  Fill Text  id=user_info_form_name  ${new_username}
  Check Checkbox  //input[@value="ROLE_${extra_role.upper()}"]
  Click With CSRF Retry  //button[@id="user_info_form_submit"]
  Success Alert Is Visible  De gebruiker is gewijzigd

Deactivate User
  [Arguments]  ${username}
  Select User  ${username}
  Click With CSRF Retry  //button[@id="disable_user_form_submit"]
  Success Alert Is Visible  Account van ${username} is gedeactiveerd.
  Filter Users  search=${username}  status=deactivated
  Get Text  //*[@data-e2e-name="user-table"]//tbody//th[contains(.,'${username}')]

Create Test User
  [Arguments]  ${role}  ${organisation}=E2E Test Organisation
  Login Admin
  Click Access Control
  ${name} =  Create New User  ${role}  ${organisation}
  RETURN  ${name}

Select User
  [Documentation]  Searches for the user first, so the user is found regardless of pagination.
  [Arguments]  ${username}
  Filter Users  search=${username}
  Click With CSRF Retry  //*[@data-e2e-name="user-table"]//a[contains(.,'${username}')]

Filter Users
  [Documentation]  Filters the user overview. The organisation is the label of the option, e.g. an organisation name
  ...  or "Alleen sitebrede rollen". Role and status are option values, e.g. ROLE_TENANT_ADMIN and deactivated.
  [Arguments]  ${search}=${EMPTY}  ${organisation}=${EMPTY}  ${role}=${EMPTY}  ${status}=${EMPTY}
  Click Access Control
  Fill Text  id=q  ${search}
  IF  '${organisation}'  Select Options By  id=organisation  label  ${organisation}
  IF  '${role}'  Select Options By  id=role  value  ${role}
  IF  '${status}'  Select Options By  id=status  value  ${status}
  Click  //form[.//input[@id="q"]]//button[@type="submit"]

Get User Row Xpath
  [Arguments]  ${username}
  RETURN  //*[@data-e2e-name="user-table"]//tbody/tr[th[contains(.,'${username}')]]

User Is Listed
  [Arguments]  ${username}
  ${row} =  Get User Row Xpath  ${username}
  Get Element Count  ${row}  should be  1

User Is Not Listed
  [Arguments]  ${username}
  ${row} =  Get User Row Xpath  ${username}
  Get Element Count  ${row}  should be  0

Get Current Logged In Username
  ${user_name} =  Get Text  //*[@data-e2e-name="profile-link"]
  RETURN  ${user_name}

Login Admin With Role
  [Arguments]  ${role}
  ${email}  ${password}  ${otp} =  Get Admin Credential Variables  ${role}
  Login Admin  username=${email}  password=${password}  otp_secret=${otp}

Get Admin Credential Variables
  [Arguments]  ${role}
  RETURN  ${${role}_EMAIL}  ${${role}_PASSWORD}  ${${role}_OTP}

Can Update A Dossier
  [Arguments]  ${dossier_reference}
  Search For A Publication  ${dossier_reference}
  Get Element States  //a[@data-e2e-name="edit-basic-details"]  contains  attached
  Click Publications

Can Not Update A Dossier
  [Arguments]  ${dossier_reference}
  Search For A Publication  ${dossier_reference}
  Get Element States  //a[@data-e2e-name="edit-basic-details"]  contains  detached
  Click Publications

Can Delete A Dossier
  [Arguments]  ${dossier_reference}
  Search For A Publication  ${dossier_reference}
  Get Element States  //a[@data-e2e-name="delete-dossier-link"]  contains  attached
  Click Publications

Can Not Delete A Dossier
  [Arguments]  ${dossier_reference}
  Search For A Publication  ${dossier_reference}
  Get Text
  ...  //section[@data-e2e-name="danger-zone"]
  ...  contains
  ...  Dit besluit is gepubliceerd en kan daarom niet meer verwijderd worden.
  Click Publications
