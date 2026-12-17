*** Comments ***
# robocop: off=no-suite-variable,no-global-variable


*** Settings ***
Documentation       Tests for the Subjects API
Library             String
Library             RequestsLibrary
Resource            ../resources/Organisations.resource
Resource            ../resources/Setup.resource
Resource            ../resources/TestData.resource


*** Variables ***
${ORGANISATION_ID}          ${EMPTY}
${CURRENT_DATE}             ${EMPTY}
${EXTERNAL_ID}              ${EMPTY}
${API_ALIAS}                publication_api
${PREVIOUS_REQUEST_BODY}    ${EMPTY}
${GENERATED_ATTACHMENT}     ${EMPTY}


*** Keywords ***
Suite Setup API
  Set Tenant Context  %{TENANT}
  Create Session
  Retrieve Organisation ID
  Set DateTime Variables

Create Session
  [Arguments]  ${alias}=publication_api
  VAR  @{client_certs} =  ${CLIENT_CERT}  ${CLIENT_KEY}
  IF  '${ENVIRONMENT}' == 'local' or '${ENVIRONMENT}' == 'docker'
    Set Environment Variable  REQUESTS_CA_BUNDLE  ${CA_BUNDLE}
    Create Client Cert Session
    ...  url=${URL_API}
    ...  alias=${alias}
    ...  client_certs=@{client_certs}
    ...  verify=${CA_BUNDLE}
    ...  debug=1
  ELSE IF  '${ENVIRONMENT}' == 'test' or '${ENVIRONMENT}' == 'acc'
    Create Client Cert Session
    ...  url=${URL_API}
    ...  alias=${alias}
    ...  client_certs=@{client_certs}
    ...  verify=True
    ...  debug=1
  ELSE
    Fatal Error  Env var ENVIRONMENT returned unsupported value '${ENVIRONMENT}'.
  END

Create Public Session
  [Arguments]  ${alias}=public
  IF  '${ENVIRONMENT}' == 'local' or '${ENVIRONMENT}' == 'docker'
    RequestsLibrary.Create Session  alias=${alias}  url=${URL_PUBLIC}  verify=${CA_BUNDLE}
  ELSE IF  '${ENVIRONMENT}' == 'test' or '${ENVIRONMENT}' == 'acc'
    # The public site on test/acc is behind htaccess basic auth; send the same credentials
    # the browser context uses, otherwise every public request is rejected with a 401.
    VAR  @{auth} =  ${HTACCESS_USERNAME}  ${HTACCESS_PASSWORD}
    RequestsLibrary.Create Session  alias=${alias}  url=${URL_PUBLIC}  verify=True  auth=${auth}
  ELSE
    Fatal Error  Env var ENVIRONMENT returned unsupported value '${ENVIRONMENT}'.
  END

Create Session For Tenant
  [Documentation]  Creates a named mTLS session for the given tenant.
  ...  Calls Set Tenant Context to configure globals, then delegates to Create Session.
  ...  Both sessions coexist independently once created.
  [Arguments]  ${tenant}  ${alias}
  Set Tenant Context  ${tenant}
  Create Session  ${alias}

Retrieve Organisation ID
  ${organisation} =  Get Object By Name From Collection  organisation  E2E Test Organisation
  VAR  ${ORGANISATION_ID} =  ${organisation}[id]  scope=suite

Get Department ID
  ${department} =  Get Object By Name From Collection  department  E2E Test Department 1
  RETURN  ${department}[id]

Get Random Department ID
  ${department_ids} =  Get Random Department IDs  1
  RETURN  ${department_ids}[0]

Get Random Department IDs
  [Arguments]  ${count}=1
  ${response} =  GET On Session  alias=${API_ALIAS}  url=${URL_API}/api/publication/v1/department
  VAR  ${departments} =  ${response.json()}[items]
  @{random_departments} =  FakerLibrary.Random Elements  ${departments}  ${count}  unique=True
  VAR  @{department_ids} =  @{EMPTY}
  FOR  ${department}  IN  @{random_departments}
    Append To List  ${department_ids}  ${department}[id]
  END
  RETURN  @{department_ids}

Get Subject ID
  ${subject} =  Get Object By Name From Collection  organisation/${ORGANISATION_ID}/subject  E2E Test Subject
  RETURN  ${subject}[id]

Get Object By Name From Collection
  [Arguments]  ${collection}  ${name}
  VAR  ${url} =  ${URL_API}/api/publication/v1/${collection}
  WHILE  True
    ${response} =  GET On Session  alias=${API_ALIAS}  url=${url}
    FOR  ${element}  IN  @{response.json()}[items]
      IF  $element['name'] == $name  RETURN  ${element}
    END
    IF  not $response.json()['hasNextPage']  BREAK
    ${path} =  Remove String Using Regexp  ${response.json()}[_links][next][href]  ^https?://[^/]+
    VAR  ${url} =  ${URL_API}${path}
  END
  Fatal Error  No Object found with name '${name}'

Upload File
  [Arguments]
  ...  ${file_location}
  ...  ${dossier_type}
  ...  ${dossier_id}
  ...  ${document_type}
  ...  ${expected_response_status}
  ...  ${document_id}=${EMPTY}
  ${binary_file} =  Get Binary File  ${file_location}
  VAR  &{headers} =  Content-Type=application/octet-stream
  IF  '${document_id}' != '${EMPTY}'
    VAR  ${document_id_snippet} =  /external/${document_id}
  ELSE
    VAR  ${document_id_snippet} =  ${EMPTY}
  END
  ${put_response} =  PUT On Session
  ...  alias=${API_ALIAS}
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/${dossier_type}/external/${dossier_id}/uploads/${document_type}${document_id_snippet}
  ...  data=${binary_file}
  ...  headers=${headers}
  ...  expected_status=any
  Should Be True
  ...  ${put_response.status_code} == ${expected_response_status}
  ...  msg=Upload ${document_type} returned ${put_response.status_code} while expecting ${expected_response_status}
  RETURN  ${put_response}

Get Date Minus
  [Arguments]  ${offset}  ${base_date}=${CURRENT_DATE}
  ${date} =  Subtract Time From Date  ${base_date}  ${offset}  %Y-%m-%d
  RETURN  ${date}

Get Date Plus
  [Arguments]  ${offset}  ${base_date}=${CURRENT_DATE}
  ${date} =  Add Time To Date  ${base_date}  ${offset}  %Y-%m-%d
  RETURN  ${date}

Get Random Grounds
  VAR  @{grounds} =
  ...  5.1.1a
  ...  5.1.1b
  ...  5.1.1c
  ...  5.1.1d
  ...  5.1.1e
  ...  5.1.2a
  ...  5.1.2b
  ...  5.1.2c
  ...  5.1.2d
  ...  5.1.2e
  ...  5.1.2f
  ...  5.1.2g
  ...  5.1.2h
  ...  5.1.2i
  ...  5.1.5
  ...  5.2
  ...  5.4
  ...  10.1a
  ...  10.1b
  ...  10.1c
  ...  10.1d
  ...  10.2a
  ...  10.2b
  ...  10.2c
  ...  10.2d
  ...  10.2e
  ...  10.2g
  ...  11.1
  ${count} =  FakerLibrary.Random Int  1  3
  @{random_grounds} =  FakerLibrary.Random Elements  ${grounds}  ${count}  unique=True
  RETURN  @{random_grounds}

Generate External ID
  ${id} =  FakerLibrary.Isbn 10
  VAR  ${EXTERNAL_ID} =  ${id}  scope=suite
  RETURN  ${EXTERNAL_ID}

Update Previous Request Body
  [Documentation]    This is not unused, it's referenced from yaml files.
  ...    A reuse_previous_request step always sends PREVIOUS_REQUEST_BODY as-is, ignoring any
  ...    'body' override in that same step, so field changes must be applied here beforehand.
  [Arguments]  ${field}  ${value}
  Set To Dictionary  ${PREVIOUS_REQUEST_BODY}  ${field}  ${value}

Previous Response Should Contain Violation
  [Documentation]    This is not unused, it's referenced from yaml files.
  [Arguments]  ${property_path}  ${message}
  VAR  @{violations} =  @{PREVIOUS_RESPONSE_BODY}[violations]
  ${matches} =  Evaluate
  ...  [v for v in $violations if v['propertyPath'] == $property_path and v['message'] == $message]
  Should Not Be Empty  ${matches}  msg=No violation '${message}' on ${property_path}: ${violations}

Add Generated Attachment To Previous Request Body
  [Documentation]    This is not unused, it's referenced from yaml files.
  ...    Placeholders like <PYTHON GUID>/<ROBOT RANDOMIZE>/<ROBOT DATE ...> are only resolved for
  ...    'request' steps, not for values passed as 'keyword' step args, so build the attachment here
  ...    with real values instead of writing a placeholder-laden dict directly in the yaml.
  ...    Stores the generated attachment as GENERATED_ATTACHMENT so a later 'keyword' step can upload
  ...    its file, since the yaml step's own 'files.attachments' list can't reference this externalId.
  [Arguments]  ${allowed_types}
  ${attachment} =  Generate Attachment  ${allowed_types}
  ${attachments} =  Copy List  ${PREVIOUS_REQUEST_BODY}[attachments]
  Append To List  ${attachments}  ${attachment}
  Set To Dictionary  ${PREVIOUS_REQUEST_BODY}  attachments  ${attachments}
  VAR  ${GENERATED_ATTACHMENT} =  ${attachment}  scope=test

Upload Generated Attachment
  [Documentation]    This is not unused, it's referenced from yaml files.
  ...    Uploads the file for the attachment previously added by Add Generated Attachment To
  ...    Previous Request Body. The resend step must set 'files.attachments: []' so the generic
  ...    upload loop in the test template doesn't also try (and fail) to upload it using stale
  ...    externalIds from the yaml.
  [Arguments]  ${dossier_type}
  Upload Attachment Document
  ...  ${dossier_type}
  ...  ${TEST_DATA_ROOT}/dummy.txt
  ...  ${EXTERNAL_ID}
  ...  ${GENERATED_ATTACHMENT}[externalId]

Generate Main Document
  [Arguments]  ${file_location}=${TEST_DATA_ROOT}/dummy.txt  ${type}=${EMPTY}
  ${filename} =  Fetch From Right  ${file_location}  /
  ${formal_date} =  Get Date Minus  1 day
  ${grounds} =  Get Random Grounds
  VAR  ${language} =  NLD
  VAR  &{main_document} =
  ...  fileName=${filename}
  ...  formalDate=${formal_date}
  ...  grounds=${grounds}
  ...  language=${language}
  IF  '${type}' != '${EMPTY}'
    Set To Dictionary  ${main_document}  type  ${type}
  END
  RETURN  ${main_document}

Generate Attachment
  [Arguments]  ${allowed_types}
  ${file_name} =  FakerLibrary.Sentence
  ${file_name} =  Catenate  ${file_name}txt
  ${type} =  FakerLibrary.Random Element  ${allowed_types}
  ${formal_date} =  Get Date Minus  1 day
  ${grounds} =  Get Random Grounds
  ${external_id} =  FakerLibrary.Uuid 4
  VAR  ${language} =  NLD
  VAR  &{main_document} =
  ...  fileName=${file_name}
  ...  formalDate=${formal_date}
  ...  grounds=${grounds}
  ...  language=${language}
  ...  type=${type}
  ...  externalId=${external_id}
  RETURN  ${main_document}

Parse Text To Date
  [Arguments]  ${dict}  ${field}
  IF  $dict[$field] is None  RETURN
  ${match} =  Get Regexp Matches  ${dict}[${field}]  <ROBOT DATE (?P<offset>[+-]+[0-9]+)>  offset
  IF  ${match}
    ${date} =  Get Current Date  result_format=%Y-%m-%d  increment=${match[0]} days
    Set To Dictionary  ${dict}  ${field}  ${date}
  END

Set Random Grounds
  [Arguments]  ${body}  ${include_documents}=${FALSE}
  ${needs_randomize} =  Evaluate  $body['mainDocument']['grounds'] == ['<ROBOT RANDOMIZE>']
  IF  ${needs_randomize}
    ${random_grounds} =  Get Random Grounds
    Set To Dictionary  ${body}[mainDocument]  grounds  ${random_grounds}
  END
  IF  ${include_documents}
    ${documents} =  Get From Dictionary  ${body}  documents  default=[]
    FOR  ${document}  IN  @{documents}
      ${needs_randomize} =  Evaluate  $document['grounds'] == ['<ROBOT RANDOMIZE>']
      IF  ${needs_randomize}
        ${random_grounds} =  Get Random Grounds
        Set To Dictionary  ${document}  grounds  ${random_grounds}
      END
    END
  END
  ${attachments} =  Get From Dictionary  ${body}  attachments  default=[]
  FOR  ${attachment}  IN  @{attachments}
    ${needs_randomize} =  Evaluate  $attachment['grounds'] == ['<ROBOT RANDOMIZE>']
    IF  ${needs_randomize}
      ${random_grounds} =  Get Random Grounds
      Set To Dictionary  ${attachment}  grounds  ${random_grounds}
    END
  END

Upload Main Document
  [Arguments]  ${dossier_type}  ${file_location}  ${dossier_id}  ${expected_response_status}=204
  ${response} =  Upload File
  ...  file_location=${file_location}
  ...  dossier_type=${dossier_type}
  ...  dossier_id=${dossier_id}
  ...  document_type=main-document
  ...  expected_response_status=${expected_response_status}
  RETURN  ${response}

Upload Attachment Document
  [Arguments]  ${dossier_type}  ${file_location}  ${dossier_id}  ${attachment_id}  ${expected_response_status}=204
  Upload File
  ...  file_location=${file_location}
  ...  dossier_type=${dossier_type}
  ...  dossier_id=${dossier_id}
  ...  document_type=attachment
  ...  document_id=${attachment_id}
  ...  expected_response_status=${expected_response_status}

Upload Document
  [Arguments]  ${dossier_type}  ${file_location}  ${dossier_id}  ${document_id}  ${expected_response_status}=204
  Upload File
  ...  file_location=${file_location}
  ...  dossier_type=${dossier_type}
  ...  dossier_id=${dossier_id}
  ...  document_type=document
  ...  document_id=${document_id}
  ...  expected_response_status=${expected_response_status}

Publication Status Should Be
  [Arguments]  ${dossier_type}  ${expected_status}
  Wait Until Keyword Succeeds  40 times  3s  Publication Status Check  ${dossier_type}  ${expected_status}

Publication Status Check
  [Arguments]  ${dossier_type}  ${expected_status}
  ${get_response} =  GET On Session
  ...  alias=${API_ALIAS}
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/${dossier_type}/external/${EXTERNAL_ID}
  Should Be Equal  ${get_response.json()}[status]  ${expected_status}

Send Put Request WooDecision
  [Arguments]  ${external_id}  ${body}  ${expected_response_status}  ${alias}=publication_api
  ${put_response} =  PUT On Session
  ...  alias=${alias}
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${external_id}
  ...  json=${body}
  ...  expected_status=any
  Should Be True
  ...  ${put_response.status_code} == ${expected_response_status}
  ...  msg=WooDecision PUT returned ${put_response.status_code} while expecting ${expected_response_status}
  RETURN  ${put_response.json()}

Verify HAL Links Are Reachable For Dossier
  [Arguments]  ${dossier_type}  ${has_documents}=${FALSE}
  Create Public Session
  ${response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/${dossier_type}/external/${EXTERNAL_ID}
  VAR  ${body} =  ${response.json()}
  Verify HAL Link  publication_api  ${body}[_links][self][href]
  Verify HAL Link  public  ${body}[_links][public][href]
  Verify Inquiry HAL Links  ${body}[_links]
  ${has_main_document} =  Run Keyword And Return Status  Dictionary Should Contain Key  ${body}  mainDocument
  IF  ${has_main_document} and $body['mainDocument'] is not None
    Verify HAL Link  public  ${body}[mainDocument][_links][public][href]
    Verify HAL Link  public  ${body}[mainDocument][_links][file][href]
    Verify HAL Link  public  ${body}[mainDocument][_links][upload][href]
  END
  ${has_attachments} =  Run Keyword And Return Status  Dictionary Should Contain Key  ${body}  attachments
  IF  ${has_attachments}
    FOR  ${attachment}  IN  @{body}[attachments]
      Verify HAL Link  public  ${attachment}[_links][public][href]
      Verify HAL Link  public  ${attachment}[_links][file][href]
      Verify HAL Link  public  ${attachment}[_links][upload][href]
    END
  END
  IF  ${has_documents}
    ${has_documents_key} =  Run Keyword And Return Status  Dictionary Should Contain Key  ${body}  documents
    IF  ${has_documents_key}
      FOR  ${document}  IN  @{body}[documents]
        Verify HAL Link  public  ${document}[_links][public][href]
        Verify HAL Link  public  ${document}[_links][file][href]
        Verify HAL Link  public  ${document}[_links][upload][href]
        Verify Inquiry HAL Links  ${document}[_links]
      END
    END
  END

Verify Inquiry HAL Links
  [Documentation]    Verifies that, when present, each inquiries link has an href and name and is reachable.
  ...    Does not require inquiries to be present, since not every dossier/document has them.
  [Arguments]  ${links}
  ${has_inquiries} =  Run Keyword And Return Status  Dictionary Should Contain Key  ${links}  inquiries
  IF  ${has_inquiries}
    FOR  ${inquiry_link}  IN  @{links}[inquiries]
      Dictionary Should Contain Key  ${inquiry_link}  href
      Dictionary Should Contain Key  ${inquiry_link}  name
      Verify HAL Link  public  ${inquiry_link}[href]
    END
  END

Verify HAL Link
  [Arguments]  ${session_alias}  ${href}
  ${path} =  Remove String Using Regexp  ${href}  ^https?://[^/]+
  ${link_response} =  GET On Session  alias=${session_alias}  url=${path}  expected_status=any
  Should Be Equal As Integers
  ...  ${link_response.status_code}
  ...  200
  ...  msg=HAL link ${href} returned ${link_response.status_code}
