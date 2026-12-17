*** Comments ***
# robotcode: ignore


*** Settings ***
Documentation       Tests for the WooDecision endpoint, utilizing a custom DataDriver reader. Actual testcases are in the file files/api/woodecision.yaml.
Library             ../../libraries/Inventory.py
Library             DataDriver  reader_class=libraries/yaml_reader.py  file_path=files/api/woodecision.yaml
Resource            ../../resources/API.resource
Resource            ../../resources/Dossier.resource
Resource            ../../resources/WooDecision.resource
Suite Setup         Suite Setup
Test Template       WooDecision Test Case
Test Tags           api  api-woodecision


*** Variables ***
${EXTERNAL_ID}                  ${EMPTY}
${STORED_DOCUMENT_EXTERNAL_ID}  ${EMPTY}
${STORED_DOCUMENT_ID}           ${EMPTY}
${PUBLICATION_CONTEXT}          ${EMPTY}
@{INVENTORY_HEADERS}
...                             Document ID  Documentnummer  Bestandsnaam  Beoordeling  Beoordelingsgrond  Toelichting
...                             Publieke link  Locatie document  Opgeschort  Gerelateerd document
...                             Locatie gerelateerd document  Besluitnaam  EmailThreadID  FamilyID  Source Type
...                             Document Date
&{JUDGEMENTS}
...                             public=Openbaar  partial_public=Deels openbaar  already_public=Reeds openbaar
...                             not_public=Niet openbaar


*** Test Cases ***
Testcases     placeholder_arg


*** Keywords ***
Suite Setup
  Suite Setup API

WooDecision Test Case
  [Arguments]  ${steps}
  FOR  ${step}  IN  @{steps}
    IF  '${step}[type]' == 'request'
      Create WooDecision
      ...  ${step}[expected_response_status]
      ...  ${step}[body]
      ...  ${step}[files]
      ...  ${step}[expected_publication_status]
      ...  ${step}[reuse_previous_request]
    ELSE IF  '${step}[type]' == 'keyword'
      Run Keyword  ${step}[keyword]  @{step["args"]}
    END
  END

Create WooDecision  # robotcode: ignore
  [Arguments]
  ...  ${expected_response_status}
  ...  ${body}
  ...  ${files}
  ...  ${expected_publication_status}
  ...  ${reuse_previous_request}=${FALSE}
  IF  ${reuse_previous_request}
    VAR  ${external_id} =  ${EXTERNAL_ID}
    VAR  ${body} =  ${PREVIOUS_REQUEST_BODY}
  ELSE
    ${external_id} =  Generate External ID
    Parse And Randomize Dossier Data  ${body}
    VAR  ${PREVIOUS_REQUEST_BODY} =  ${body}  scope=test  # robotcode: ignore
  END
  ${response} =  Send Put Request WooDecision  ${external_id}  ${body}  ${expected_response_status}
  VAR  ${PREVIOUS_RESPONSE_BODY} =  ${response}  scope=test  # robotcode: ignore
  IF  '${expected_response_status}' == '200'
    IF  $files["mainDocument"] is not None
      Upload Main Document
      ...  woo-decision
      ...  ${files}[mainDocument][file]
      ...  ${response}[externalId]
      ...  ${files}[mainDocument][expected_response_status]
    END
    FOR  ${attachment}  IN  @{files}[attachments]
      Upload Attachment Document
      ...  woo-decision
      ...  ${attachment}[file]
      ...  ${response}[externalId]
      ...  ${attachment}[externalId]
      ...  ${attachment}[expected_response_status]
    END
    FOR  ${document}  IN  @{files}[documents]
      Upload Document
      ...  woo-decision
      ...  ${document}[file]
      ...  ${response}[externalId]
      ...  ${document}[externalId]
      ...  ${document}[expected_response_status]
    END
    Publication Status Should Be  woo-decision  ${expected_publication_status}
  END

Parse And Randomize Dossier Data
  [Arguments]  ${body}
  ${dossier_number} =  Generate Dossier Reference Number
  ${title} =  Catenate  Robot API ${dossier_number}
  ${department_id} =  Get Department ID
  ${subject_id} =  Get Subject ID
  Set To Dictionary  ${body}  dossierNumber  robot-api-${dossier_number}
  Set To Dictionary  ${body}  title  ${title}
  Set To Dictionary  ${body}  departmentId  ${department_id}
  Set To Dictionary  ${body}  subjectId  ${subject_id}
  Parse Dates  ${body}
  Generate Unique Document IDs  ${body}
  Set Random Grounds  ${body}  include_documents=${TRUE}
  Resolve Stored External Id References  ${body}

Parse Dates
  [Arguments]  ${body}
  Parse Text To Date  ${body}  dateFrom
  Parse Text To Date  ${body}  dateTo
  Parse Text To Date  ${body}  previewDate
  Parse Text To Date  ${body}  publicationDate
  Parse Text To Date  ${body}[mainDocument]  formalDate
  IF  ${body}[attachments]
    FOR  ${attachment}  IN  @{body}[attachments]
      Parse Text To Date  ${attachment}  formalDate
    END
  END
  IF  ${body}[documents]
    FOR  ${document}  IN  @{body}[documents]
      Parse Text To Date  ${document}  documentDate
    END
  END

Generate Unique Document IDs
  [Arguments]  ${body}
  IF  ${body}[documents]
    IF  not $PUBLICATION_CONTEXT
      ${publication_context} =  Generate Publication Context
      VAR  ${PUBLICATION_CONTEXT} =  ${publication_context}  scope=test
    END
    FOR  ${document}  IN  @{body}[documents]
      IF  '${document}[publicationContext]' == '<ROBOT RANDOM CONTEXT>'
        Set To Dictionary  ${document}  publicationContext  ${PUBLICATION_CONTEXT}
      END
      ${document_id} =  FakerLibrary.Random Int  min=100000000  max=999999999
      ${document_id} =  Convert To String  ${document_id}
      IF  '${document}[documentId]' == '<ROBOT RANDOM INT>'
        Set To Dictionary  ${document}  documentId  ${document_id}
      END
      IF  '${document}[documentId]' == '<STORED DOCUMENT ID>'
        Set To Dictionary  ${document}  documentId  ${STORED_DOCUMENT_ID}
      END
    END
  END

Store WooDecision Document ID
  [Documentation]    This is not unused, it's referenced from the YAML file.
  VAR  ${STORED_DOCUMENT_ID} =  ${PREVIOUS_REQUEST_BODY}[documents][0][documentId]  scope=test

Send Put Request WooDecision
  [Arguments]  ${external_id}  ${body}  ${expected_response_status}
  ${put_response} =  PUT On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${external_id}
  ...  json=${body}
  ...  expected_status=any
  Should Be True
  ...  ${put_response.status_code} == ${expected_response_status}
  ...  msg=WooDecision PUT returned ${put_response.status_code} while expecting ${expected_response_status}
  RETURN  ${put_response.json()}

Verify WooDecision Is Complete In Admin
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Open Publications In Admin
  Wait Until Keyword Succeeds  10x  3s  Publication Row Should Not Contain  ${DOSSIER_REFERENCE}  Incompleet

Verify WooDecision Is Incomplete In Admin
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Open Publications In Admin
  Wait Until Keyword Succeeds  10x  3s  Publication Row Should Contain  ${DOSSIER_REFERENCE}  Incompleet

Verify WooDecision Document Is Viewable In Admin
  [Documentation]    This is not unused, it's referenced from the YAML file.
  VAR  ${document_id} =  ${PREVIOUS_REQUEST_BODY}[documents][0][documentId]
  Open Publications In Admin
  Wait Until Keyword Succeeds  10x  3s  Search And Click Document  ${document_id}
  Get Text  //*[@data-e2e-name="document-nr"]  contains  ${document_id}
  Get Element Count  //*[@data-e2e-name="retract"]  ==  0

Open WooDecision Documents In Admin
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Open Publications In Admin
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click  //*[@data-e2e-name="documents-link"]//a
  Wait For Elements State  //table[@data-e2e-name="dossier-documents"]  visible

Verify WooDecision Documents Overview Is Read Only
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Get Element Count  //*[@data-e2e-name="replace-report"]  ==  0
  Get Element Count  //*[@data-e2e-name="replace-documents"]  ==  0

Open WooDecision Document From Overview
  [Documentation]    This is not unused, it's referenced from the YAML file.
  VAR  ${document_id} =  ${PREVIOUS_REQUEST_BODY}[documents][0][documentId]
  Click  //table[@data-e2e-name="dossier-documents"]//*[@data-e2e-name="doc-link"][contains(.,'${document_id}')]
  Get Text  //*[@data-e2e-name="document-nr"]  contains  ${document_id}
  Get Element Count  //*[@data-e2e-name="retract"]  ==  0
  Go Back

Find WooDecision Document Via Overview Search
  [Documentation]    This is not unused, it's referenced from the YAML file.
  VAR  ${document_id} =  ${PREVIOUS_REQUEST_BODY}[documents][1][documentId]
  Wait Until Keyword Succeeds  10x  3s  Search And Click Document In Overview  ${document_id}
  Get Text  //*[@data-e2e-name="document-nr"]  contains  ${document_id}

Search And Click Document In Overview
  [Arguments]  ${document_id}
  Type Text  //input[@data-e2e-name="dossier-search-results"]  ${document_id}  delay=50 ms  clear=${TRUE}
  Click
  ...  //div[@data-e2e-name="search-previews-results"]//table[@data-e2e-name="table-document"]//tr[contains(.,'${document_id}')]//a

Publication Row Should Contain
  [Arguments]  ${dossier_reference}  ${text}
  Click Publications
  Get Text  //table[@data-e2e-name="dossiers-table"]//tr[contains(.,'${dossier_reference}')]  contains  ${text}

Publication Row Should Not Contain
  [Arguments]  ${dossier_reference}  ${text}
  Click Publications
  Get Text  //table[@data-e2e-name="dossiers-table"]//tr[contains(.,'${dossier_reference}')]  not contains  ${text}

Verify WooDecision Document Processing
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_upload_status}
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  Should Be Equal  ${get_response.json()}[documents][0][uploadStatus]  ${expected_upload_status}

Wait For WooDecision Document Processing
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_upload_status}
  Wait Until Keyword Succeeds  10x  3s  All WooDecision Documents Have Upload Status  ${expected_upload_status}

All WooDecision Documents Have Upload Status
  [Arguments]  ${expected_upload_status}
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  FOR  ${document}  IN  @{get_response.json()}[documents]
    Should Be Equal  ${document}[uploadStatus]  ${expected_upload_status}
  END

Change Document Date
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Set To Dictionary  ${PREVIOUS_REQUEST_BODY}[documents][0]  documentDate  2000-01-01

Store WooDecision Document Nr
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  VAR  ${STORED_DOCUMENT_NUMBER} =  ${get_response.json()}[documents][0][documentNumber]  scope=test

Change Document ID
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${new_document_id} =  FakerLibrary.Random Int  min=1  max=99999
  ${new_document_id} =  Convert To String  ${new_document_id}
  Set To Dictionary  ${PREVIOUS_REQUEST_BODY}[documents][0]  documentId  ${new_document_id}

Verify WooDecision Document Nr Changed
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  VAR  ${document_number} =  ${get_response.json()}[documents][0][documentNumber]
  Should Not Be Equal  ${document_number}  ${STORED_DOCUMENT_NUMBER}

Store WooDecision Document External Id
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  VAR  ${STORED_DOCUMENT_EXTERNAL_ID} =  ${get_response.json()}[documents][0][externalId]  scope=test

Resolve Stored External Id References
  [Documentation]    It replaces any occurrence of <STORED DOCUMENT EXTERNAL ID> in the refersTo lists with the actual stored external id from the previous request,
  ...    allowing to link documents together across multiple requests.
  [Arguments]  ${body}
  IF  ${body}[documents]
    FOR  ${document}  IN  @{body}[documents]
      VAR  ${refers_to} =  ${document}[refersTo]
      IF  $refers_to and '<STORED DOCUMENT EXTERNAL ID>' in $refers_to
        ${new_refers_to} =  Evaluate
        ...  [$STORED_DOCUMENT_EXTERNAL_ID if v == '<STORED DOCUMENT EXTERNAL ID>' else v for v in $refers_to]
        Set To Dictionary  ${document}  refersTo  ${new_refers_to}
      END
    END
  END

Verify HAL Links Are Reachable
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Verify HAL Links Are Reachable For Dossier  woo-decision  has_documents=${TRUE}

WooDecision Period Should Match Previous Request
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  Should Be Equal  ${get_response.json()}[dateFrom]  ${PREVIOUS_REQUEST_BODY}[dateFrom]
  Should Be Equal  ${get_response.json()}[dateTo]  ${PREVIOUS_REQUEST_BODY}[dateTo]

Verify WooDecision Period On Public
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_period}
  Suite Setup Generic
  Navigate To Dossier On Public  ${DOSSIER_REFERENCE}
  Get Text  //*[@data-e2e-name="dossier-metadata-period"]  contains  ${expected_period}

Deeply Validate WooDecision On Public
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Suite Setup Generic
  Navigate To Dossier On Public  ${DOSSIER_REFERENCE}
  Verify WooDecision Dossier Metadata On Public
  ${inventory_file} =  Download WooDecision Inventory
  Verify WooDecision Inventory Matches Documents  ${inventory_file}
  Download WooDecision Main Document
  Download WooDecision Documents
  Bulk Download WooDecision Documents

Verify WooDecision Dossier Metadata On Public
  ${reference_lower} =  Convert To Lower Case  ${DOSSIER_REFERENCE}
  Get Text  //*[@data-e2e-name="dossier-metadata-title"]  contains  ${DOSSIER_REFERENCE}
  Get Text  //*[@data-e2e-name="dossier-metadata-number"]  contains  ${reference_lower}

Verify WooDecision Inventory Matches Documents
  [Arguments]  ${inventory_file}
  ${headers}  ${rows} =  Read Inventory Rows  ${inventory_file}
  Lists Should Be Equal  ${headers}  ${INVENTORY_HEADERS}
  VAR  @{documents} =  @{PREVIOUS_REQUEST_BODY}[documents]
  Length Should Be  ${rows}  ${{ len($documents) }}
  # Document order in the inventory is not fixed, so look up each row by its Document ID
  &{rows_by_id} =  Evaluate  {row['Document ID']: row for row in $rows}
  FOR  ${document}  IN  @{documents}
    VAR  ${document_id} =  ${document}[documentId]
    VAR  ${row} =  ${rows_by_id}[${document_id}]
    Verify Inventory Row  ${row}  ${document}  ${documents}
  END

Verify Inventory Row
  [Arguments]  ${row}  ${document}  ${documents}
  # Document numbers are stored in lowercase
  ${document_number} =  Convert To Lower Case  ${document}[publicationContext]-${document}[documentId]
  ${related_numbers} =  Get Related Document Numbers  ${document}  ${documents}
  Should Be Equal  ${row}[Documentnummer]  ${document_number}
  Should Be Equal  ${row}[Bestandsnaam]  ${document}[fileName]
  Should Be Equal  ${row}[Beoordeling]  ${JUDGEMENTS}[${document}[judgement]]
  Should Be Equal  ${row}[Beoordelingsgrond]  ${{ ';'.join($document['grounds']) }}
  Should Be Equal  ${row}[Toelichting]  ${document}[remark]
  Should Be Equal  ${row}[Publieke link]  ${{ '\\n'.join($document['links']) }}
  Should End With  ${row}[Locatie document]  /document/${document_number}
  Should Be Equal  ${row}[Opgeschort]  ${{ 'ja' if $document['isSuspended'] else '' }}
  Should Be Equal  ${row}[Gerelateerd document]  ${related_numbers}
  Length Should Be  ${{ [url for url in $row['Locatie gerelateerd document'].split(';') if url] }}
  ...  ${{ len($document['refersTo']) }}
  Should Be Equal  ${row}[Besluitnaam]  ${PREVIOUS_REQUEST_BODY}[title]
  Should Be Equal  ${row}[EmailThreadID]  ${{ str($document['threadId'] or '') }}
  Should Be Equal  ${row}[FamilyID]  ${{ str($document['familyId'] or '') }}
  Should Be Equal  ${row}[Source Type]  ${document}[sourceType]
  Should Be Equal  ${row}[Document Date]  ${document}[documentDate]

Download WooDecision Main Document
  Click  //*[@data-e2e-name="main-document-detail-link"]
  Generic Download Click  //a[@data-e2e-name="download-file-link"]
  Go Back

Download WooDecision Documents
  ${doc_count} =  Get Element Count  //*[@data-e2e-name="tabs-documenten-content-1"]//tbody//tr
  FOR  ${i}  IN RANGE  ${doc_count}
    ${index} =  Evaluate  ${i} + 1
    Click  (//*[@data-e2e-name="tabs-documenten-content-1"]//tbody//tr)[${index}]//td[3]//a
    Generic Download Click  //a[@data-e2e-name="download-file-link"]
    Go Back
  END

Bulk Download WooDecision Documents
  ${dossier_url} =  Get Url
  Click  //*[@data-e2e-name="download-documents-button"]
  Wait Until Keyword Succeeds  5x  2s  Get Element  //a[@data-e2e-name="download-file-link"]
  Generic Download Click  //a[@data-e2e-name="download-file-link"]  zip
  Go To  ${dossier_url}

UploadStatus Is No Upload Required
  [Documentation]    This is not unused, it's referenced from the YAML file.
  Verify WooDecision Document Processing  no_upload_required

Public Document Page Should Show Links
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  @{expected_links}
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  Suite Setup Generic
  Go To  ${get_response.json()}[documents][0][_links][public][href]
  Get Element Count  //td[@data-e2e-name="links"]//a  ==  ${{ len($expected_links) }}
  FOR  ${link}  IN  @{expected_links}
    Get Element Count  //td[@data-e2e-name="links"]//a[@href="${link}"]  ==  1
  END
  Get Element Count  //td[@data-e2e-name="remark"]//a  ==  0

Public Document Notification Should Show Link
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_link}
  Get Element Count  //*[@data-e2e-name="notifications"]//a[@href="${expected_link}"]  ==  1

Remove Links From First Document
  [Documentation]    This is not unused, it's referenced from the YAML file.
  VAR  @{links} =  @{EMPTY}
  Set To Dictionary  ${PREVIOUS_REQUEST_BODY}[documents][0]  links  ${links}

Add Already Public Document Without Link
  [Documentation]    This is not unused, it's referenced from the YAML file.
  ${document} =  Copy Dictionary  ${PREVIOUS_REQUEST_BODY}[documents][0]  deepcopy=${TRUE}
  ${external_id} =  FakerLibrary.Uuid 4
  ${external_id} =  Convert To String  ${external_id}
  ${document_id} =  FakerLibrary.Random Int  min=100000000  max=999999999
  ${document_id} =  Convert To String  ${document_id}
  VAR  @{links} =  @{EMPTY}
  Set To Dictionary  ${document}  externalId=${external_id}  documentId=${document_id}  links=${links}
  Append To List  ${PREVIOUS_REQUEST_BODY}[documents]  ${document}

First Document Should Have Link
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_link}
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  Should Contain  ${get_response.json()}[documents][0][links]  ${expected_link}

WooDecision Should Have Document Count
  [Documentation]    This is not unused, it's referenced from the YAML file.
  [Arguments]  ${expected_count}
  ${get_response} =  GET On Session
  ...  alias=publication_api
  ...  url=${URL_API}/api/publication/v1/organisation/${ORGANISATION_ID}/dossiers/woo-decision/external/${EXTERNAL_ID}
  Length Should Be  ${get_response.json()}[documents]  ${expected_count}
