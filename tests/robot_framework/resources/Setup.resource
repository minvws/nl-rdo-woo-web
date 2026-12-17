*** Comments ***
# robocop: off=no-suite-variable


*** Settings ***
Documentation       Resource file with generic keywords.
Library             DateTime
Library             OperatingSystem
Library             Process
Library             String
Library             Browser
Library             DateTimeTZ
Library             DependencyLibrary
Library             OTP
Resource            Admin.resource
Resource            Public.resource


*** Variables ***
${ENVIRONMENT}          ${EMPTY}
&{TENANT_CONFIGS}       &{EMPTY}
${URL_ADMIN}            ${EMPTY}
${URL_PUBLIC}           ${EMPTY}
${URL_API}              ${EMPTY}
${CLIENT_CERT}          ${EMPTY}
${CLIENT_KEY}           ${EMPTY}
${CA_BUNDLE}            ${EMPTY}
${ADMIN_EMAIL}          ${EMPTY}
${ADMIN_PASSWORD}       ${EMPTY}
${HTACCESS_USERNAME}    ${EMPTY}
${HTACCESS_PASSWORD}    ${EMPTY}
${DOSSIER_REFERENCE}    ${EMPTY}


*** Keywords ***
Suite Setup Generic
  [Documentation]  Opens a new browser and sets environment specific credential variables.
  Set Library Search Order  Browser  XML
  Set DateTime Variables
  Set Tenant Context  %{TENANT}
  ${config} =  Get From Dictionary  ${TENANT_CONFIGS}  %{TENANT}
  IF  '${ENVIRONMENT}' == 'local' or '${ENVIRONMENT}' == 'docker'
    Open Browser And BaseUrl
    ${admin_email} =  Get Pabot Process Admin Email
    Set Credential Variables  ${admin_email}  ${ADMIN_PASSWORD}  ${config}[ADMIN_SECRET]
  ELSE IF  '${ENVIRONMENT}' == 'test' or '${ENVIRONMENT}' == 'acc'
    Open Browser And BaseUrl  http_username=${config}[HTACCESS_USERNAME]  http_password=${config}[HTACCESS_PASSWORD]
    Set Credential Variables  ${config}[ADMIN_EMAIL]  ${config}[ADMIN_PASSWORD]  ${config}[ADMIN_SECRET]
  ELSE IF  '${ENVIRONMENT}' == 'prod'
    # Prod has no fixture credentials committed to the repo; only public (read-only) checks run here.
    Open Browser And BaseUrl
  ELSE
    Fatal Error  Env var ENVIRONMENT returned unsupported value '${ENVIRONMENT}'.
  END
  Set Browser Timeout  1 min

Set Credential Variables
  [Arguments]  ${username}  ${password}  ${otp_secret}
  VAR  ${ADMIN_USER} =  ${username}  scope=suite
  VAR  ${ADMIN_PASSWORD} =  ${password}  scope=suite
  VAR  ${ADMIN_OTP_SECRET} =  ${otp_secret}  scope=suite

Get Pabot Process Admin Email
  ${pool_id} =  Get Variable Value  ${PABOTEXECUTIONPOOLID}  0
  IF  '${pool_id}' == '0'  RETURN  ${ADMIN_EMAIL}
  ${email} =  Replace String  ${ADMIN_EMAIL}  @  +worker${pool_id}@  count=1
  RETURN  ${email}

Set DateTime Variables
  ${time} =  Get Time  format=%Y-%m-%d %H:%M:%S
  ${date} =  Get Current Date  result_format=%Y-%m-%d
  ${timestamp} =  Get Utc Timestamp
  ${date2} =  Convert Timestamp Format  ${timestamp}  time_format=d MMMM y  locale=nl
  ${epoch} =  Get Time  format=epoch
  VAR  ${CURRENT_TIME} =  ${time}  scope=suite
  VAR  ${CURRENT_DATE} =  ${date}  scope=suite
  VAR  ${CURRENT_DATE_FORMAT2} =  ${date2}  scope=suite
  VAR  ${CURRENT_EPOCH} =  ${epoch}  scope=suite

Open Browser And BaseUrl
  [Arguments]  ${slow_mo}=50ms  ${http_username}=${EMPTY}  ${http_password}=${EMPTY}
  VAR  ${device} =  %{DEVICE=Desktop Chrome}
  ${device_context} =  Get Device  ${device}
  IF  'Desktop' in '${device}' and '${ENVIRONMENT}' != 'local' and '${ENVIRONMENT}' != 'docker'
    # When not running locally on potentially a laptop screen, we resize the viewport so it fits within a 1920x1080 resolution.
    VAR  ${viewport} =  { "width": 1920, "height": 970 }
  ELSE
    VAR  ${viewport} =  ${device_context}[viewport]
  END
  New Browser
  ...  browser=${device_context}[defaultBrowserType]
  ...  headless=%{HEADLESS=false}
  ...  args=["--ignore-certificate-errors", "--lang=nl", "--disable-dev-shm-usage", "--no-sandbox"]
  ...  slowMo=${slow_mo}
  IF  '${http_username}' != '${EMPTY}'
    VAR  ${username} =  ${http_username}
    VAR  ${password} =  ${http_password}
    New Context
    ...  &{device_context}
    ...  locale=nl-NL
    ...  viewport=${viewport}
    ...  httpCredentials={'username': '$username', 'password': '$password'}
  ELSE
    New Context  &{device_context}  locale=nl-NL  viewport=${viewport}
  END
  New Page
  Go To Public

Set Tenant Context
  [Documentation]  Sets all tenant-specific Robot Framework variables from the TENANT_CONFIGS dictionary.
  ...  'prod' only has a URL_PUBLIC configured, since only public (read-only) checks run against it.
  [Arguments]  ${tenant}
  ${env} =  Get Environment Variable  ENVIRONMENT  local
  VAR  ${ENVIRONMENT} =  ${env}  scope=suite
  VAR  ${TENANT} =  ${tenant}  scope=suite
  IF  '${env}' == 'prod'
    ${config} =  Get From Dictionary  ${TENANT_CONFIGS}  ${TENANT}
    VAR  ${URL_PUBLIC} =  ${config}[URL_PUBLIC]  scope=suite
  ELSE
    ${config} =  Get From Dictionary  ${TENANT_CONFIGS}  ${TENANT}
    VAR  ${URL_ADMIN} =  ${config}[URL_ADMIN]  scope=suite
    VAR  ${URL_PUBLIC} =  ${config}[URL_PUBLIC]  scope=suite
    VAR  ${URL_API} =  ${config}[URL_API]  scope=suite
    VAR  ${CLIENT_CERT} =  ${config}[CLIENT_CERT]  scope=suite
    VAR  ${CLIENT_KEY} =  ${config}[CLIENT_KEY]  scope=suite
    VAR  ${CA_BUNDLE} =  ${config}[CA_BUNDLE]  scope=suite
    ${admin_email} =  Get From Dictionary  ${config}  ADMIN_EMAIL  default=${EMPTY}
    VAR  ${ADMIN_EMAIL} =  ${admin_email}  scope=suite
    ${admin_password} =  Get From Dictionary  ${config}  ADMIN_PASSWORD  default=${EMPTY}
    VAR  ${ADMIN_PASSWORD} =  ${admin_password}  scope=suite
    ${htaccess_username} =  Get From Dictionary  ${config}  HTACCESS_USERNAME  default=${EMPTY}
    VAR  ${HTACCESS_USERNAME} =  ${htaccess_username}  scope=suite
    ${htaccess_password} =  Get From Dictionary  ${config}  HTACCESS_PASSWORD  default=${EMPTY}
    VAR  ${HTACCESS_PASSWORD} =  ${htaccess_password}  scope=suite
  END
