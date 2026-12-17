# Overzicht van rollen

Deze tabel laat zien wat iedere rol in de Balie mag. Waarvoor de rollen bedoeld zijn, lees je in
[Rollen en rechten](../werking/rollen-en-rechten.md). Een gebruiker kan meerdere rollen hebben; de rechten tellen dan
bij elkaar op.

| Wat                                           | Tenantbeheerder | Organisatiebeheerder | Publicatiebeheerder | Alleen lezen | Contentbeheerder | Platformbeheerder |
|-----------------------------------------------|-----------------|----------------------|---------------------|--------------|------------------|-------------------|
| Publicaties inzien                            | Ja              | Nee                  | Ja                  | Ja¹          | Nee              | Nee               |
| Publicaties aanmaken, wijzigen en publiceren  | Ja              | Nee                  | Ja                  | Nee          | Nee              | Nee               |
| Niet-gepubliceerde publicaties verwijderen    | Ja              | Nee                  | Ja                  | Nee          | Nee              | Nee               |
| Referentienummer wijzigen na publicatie       | Nee             | Ja²                  | Nee                 | Nee          | Nee              | Nee               |
| Zaken inzien                                  | Ja              | Ja                   | Ja                  | Ja           | Nee              | Nee               |
| Zaken aanmaken en koppelen                    | Ja              | Ja                   | Ja                  | Nee          | Nee              | Nee               |
| Onderwerpen en verhaallijnen beheren          | Ja              | Ja                   | Nee                 | Nee          | Nee              | Nee               |
| Gebruikers beheren                            | Ja              | Eigen organisatie    | Nee                 | Nee          | Nee              | Nee               |
| Landingspagina's van bestuursorganen wijzigen | Ja              | Eigen organisatie    | Nee                 | Nee          | Ja               | Nee               |
| Contentpagina's beheren                       | Nee             | Nee                  | Nee                 | Nee          | Ja               | Nee               |
| Bestuursorganen inzien                        | Ja              | Eigen organisatie    | Nee                 | Nee          | Nee              | Nee               |
| Organisaties en bestuursorganen beheren       | Ja              | Nee                  | Nee                 | Nee          | Nee              | Nee               |
| Wisselen tussen organisaties                  | Ja              | Nee                  | Nee                 | Nee          | Nee              | Nee               |
| Statistieken & Monitoring                     | Nee             | Nee                  | Nee                 | Nee          | Nee              | Ja                |
| Overige pagina's onder Platformbeheer         | Nee             | Nee                  | Nee                 | Nee          | Nee              | Ja                |

¹ Alleen lezen ziet de documenten van een **Woo-besluit** pas als het besluit gepubliceerd is.

² Alleen in combinatie met de rol Publicatiebeheerder, omdat je daarvoor de publicatie moet kunnen bewerken. Zolang een
publicatie een concept is, kan iedereen die de publicatie mag wijzigen het referentienummer aanpassen.

## Rollen toekennen

| Rol                  | Kan worden toegekend door             |
|----------------------|---------------------------------------|
| Tenantbeheerder      | Tenantbeheerder                       |
| Organisatiebeheerder | Tenantbeheerder, Organisatiebeheerder |
| Publicatiebeheerder  | Tenantbeheerder, Organisatiebeheerder |
| Alleen lezen         | Tenantbeheerder, Organisatiebeheerder |
| Contentbeheerder     | Tenantbeheerder                       |
| Platformbeheerder    | Tenantbeheerder                       |
