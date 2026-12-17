*** Settings ***
Documentation       A collection of miscellaneous tests.
Resource            ../../resources/Covenant.resource
Resource            ../../resources/Departments.resource
Resource            ../../resources/Organisations.resource
Resource            ../../resources/Setup.resource
Resource            ../../resources/TestData.resource
Resource            ../../resources/WooDecision.resource
Suite Setup         Suite Setup
Suite Teardown      Suite Teardown
Test Setup          Go To Admin
Test Tags           ci  misc


*** Variables ***
${DOSSIER_REFERENCE}    ${EMPTY}


*** Test Cases ***
Replace Main Document On A Public WooDecision
  Click Publications
  Publish Generated Test WooDecision
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Edit Decision
  Edit Main Document
  Upload Besluitbrief  files/dummy.txt

Replace Main Document On A Public Covenant
  Click Publications
  Publish Test Covenant  has_attachment=${TRUE}
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Edit Details
  Edit Main Document
  Upload Covenant  files/dummy.txt

Edit An Existing Main Document
  [Documentation]  Relies on the previous test having created any kind of publication
  Click Publications
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Edit Details
  Edit Main Document
  Fill Text  //dialog[@open]//input[@name="internalReference"]  1234567890
  Click  //dialog[@open]//button[@data-e2e-name="submit"]
  Success Alert Is Visible  is bijgewerkt

Remove An Attachment
  Click Publications
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Edit Details
  ${attachment_file_name} =  Get Text
  ...  //*[@data-e2e-name="attachments"]//span[contains(@class,'bhr-file__file-name')]
  Click  //*[@data-e2e-name="attachments"]//*[@data-e2e-name="withdraw-file"]
  Check Checkbox  id=withdraw_attachment_form_reason_0
  ${reason} =  Fakerlibrary.Text  200
  Fill Text  id=withdraw_attachment_form_explanation  ${reason}
  Click  id=withdraw_attachment_form_submit
  Success Alert Is Visible  De bijlage is ingetrokken.
  Click Breadcrumb Element  3
  Get Text  id=inhoud  not contains  ${attachment_file_name}

Verify Document Relations
  [Tags]  relations
  ${prod_report}  ${docs}  ${_} =  Randomize Production Report
  ...  files/woodecision/relations.xlsx
  ...  files/woodecision/relations.zip
  Click Publications
  Publish Test WooDecision
  ...  production_report=${prod_report}
  ...  documents=${docs}
  ...  number_of_documents=10
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Public URL
  # Check decision of 10
  Get Element Count  //*[@data-e2e-name="documents-section"]//tbody//tr  should be  10
  Click  //*[@data-e2e-name="documents-section"]//tbody//tr//a[contains(.,"doc1.pdf")]
  # Check family id
  Get Element Count  //*[@data-e2e-name="documents-section"]//tbody//tr  should be  5
  Click  //*[@data-e2e-name="documents-section"]//tbody//tr//a[contains(.,"email2")]
  # Check related id
  Get Text  //*[@data-e2e-name="notifications"]  contains  test doc5.pdf heeft een sterke relatie met dit document.
  # Check email thread id
  Get Element Count  //*[@data-e2e-name="documents-section"][1]//tbody//tr  should be  3
  # Check email attachments
  Get Element Count  //*[@data-e2e-name="documents-section"][2]//tbody//tr  should be  5

Replace Main Document On A Preview WooDecision
  Click Publications
  Publish Generated Test WooDecision  publication_status=Gepland
  Search For A Publication  ${DOSSIER_REFERENCE}
  # Now we open the publication, edit the decision and upload a new main document (besluitbrief)
  Click Edit Decision
  Edit Main Document
  Upload Besluitbrief  files/dummy.txt

Update Department Texts
  Click Departments
  Click Specific Department  E2E-DEP1
  Fill Text  //*[@id="department_feedback_content"]  Stuur drie rooksignalen voor zonsondergang
  Fill Text  //*[@id="department_responsibility_content"]  Bassie is verantwoordelijk!
  Click Save Department
  Click Publications
  Publish Generated Test WooDecision  department=E2E Test Department 1
  Search For A Publication  ${DOSSIER_REFERENCE}
  Click Public URL
  Get Text  //*[@data-e2e-name="responsible"]  contains  Bassie is verantwoordelijk!
  Click  (//*[@data-e2e-name="tabs-documenten-content-1"]//tbody//a)[1]
  Get Text  //*[@data-e2e-name="grounds"]  contains  Stuur drie rooksignalen voor zonsondergang

Create A WooDecision
  [Documentation]  Simple and quick testcase to create a WooDecision
  [Tags]  -ci  single
  Click Publications
  Publish Generated Test WooDecision

Upload A File With Incorrect File And/Or Mimetype
  [Documentation]  Uploads a PDF hidden as an Excel file to verify that this is not allowed.
  VAR  ${type} =  covenant
  Generate Test Data Set  ${type}
  Click Publications
  Create New Dossier  ${type}
  Fill Out Basic Details  type=${type}
  Click  " Convenant toevoegen... "
  VAR  ${mismatched_files_warning} =  //dialog[@open]//*[@data-e2e-name="mismatched-files-warning"]
  Get Element Count  ${mismatched_files_warning}  should be  0
  Upload File By Selector  //dialog[@open]//input[@name="uploadUuid"]  files/magicbytes-fail.xlsx
  Wait For Elements State  ${mismatched_files_warning}  attached  timeout=30s

Change The Publication Date Of A Scheduled Publication To Today
  [Documentation]  The admin history keeps the originally scheduled date and logs the change
  ...    from the old to the new date. Neither entry is shown on the public site.
  ...    A covenant is used because it has no preview date: a WooDecision with a preview date
  ...    of today skips the scheduled status and goes straight to preview.
  VAR  ${type} =  covenant
  Generate Test Data Set  ${type}
  Click Publications
  Create New Dossier  ${type}
  Fill Out Basic Details  type=${type}
  Fill Out Covenant Details
  ${today} =  Get Current Date
  ${next_week} =  Add Time To Date  ${today}  7 days
  Fill Publication Date  ${next_week}
  Click Save And Prepare
  Click Publications
  Search For A Publication  ${DOSSIER_REFERENCE}
  ${today_formatted} =  Convert Date  ${today}  result_format=%d-%m-%Y
  ${next_week_formatted} =  Convert Date  ${next_week}  result_format=%d-%m-%Y
  Verify Admin Dossier History  Publicatie gepland op ${next_week_formatted}
  Click Edit Publication
  Fill Publication Date  ${today}
  Click Save And Prepare
  Click Publications
  Search For A Publication  ${DOSSIER_REFERENCE}
  Verify Admin Dossier History  Publicatie gepland op ${next_week_formatted}
  Verify Admin Dossier History  Datum publicatie aangepast van ${next_week_formatted} naar ${today_formatted}
  Click Public URL
  Wait Until Keyword Succeeds  10x  3s  Reload And Verify Document History  Gepubliceerd
  Get Text  //*[@data-e2e-name="document-history"]  not contains  Publicatie gepland
  Get Text  //*[@data-e2e-name="document-history"]  not contains  Datum publicatie aangepast


*** Keywords ***
Suite Setup
  Suite Setup Generic
  Login Admin
  Select Organisation

Suite Teardown
  No-Click Logout

Reload And Verify Document History
  [Arguments]  ${history}
  Reload
  Verify Document History  ${history}
