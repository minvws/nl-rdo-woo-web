# Omgevingen

Het Woo Publicatieplatform is één installatie die door meerdere ministeries wordt gebruikt. Ieder ministerie heeft een
eigen **omgeving**; in de technische documentatie heet dat een *tenant*. Een omgeving heeft:

- een eigen **publieke website** op het domein van het ministerie, voor deze omgeving {{ portal_link }};
- een eigen **Balie**, voor deze omgeving {{ balie_link }}. Gebruikersaccounts gelden voor één omgeving: wie in twee
  omgevingen werkt, heeft in elke omgeving een eigen account. Binnen de omgeving hoort iedere gebruiker bij één
  organisatie, zie [Rollen en rechten](rollen-en-rechten.md). Publicaties die via de API zijn aangeleverd, staan ook in de
  Balie van de omgeving;
- een eigen adres voor de **[Publicatie API](publicatie-api.md)**. Aan het adres herkent het platform bij welke omgeving
  een verzoek hoort. Een bronsysteem kan de API pas gebruiken als zijn certificaat is ingericht, zie
  [Aansluiten op de Publicatie API](../aansluiten/publicatie-api.md);
- eigen **gegevens**: iedere omgeving heeft een eigen database en eigen bestandsopslag. Publicaties, gebruikers en
  contentpagina's van de ene omgeving zijn niet zichtbaar in een andere omgeving.

De applicatie zelf wordt door alle omgevingen gedeeld.

Binnen een omgeving kunnen één of meer [organisaties](organisatie-en-bestuursorgaan.md) publiceren. De
[contentpagina's](../balie/contentbeheer/contentpaginas.md) van de publieke website gelden voor de hele omgeving.

Hoe een ministerie een eigen omgeving krijgt, lees je in [Een eigen omgeving aanvragen](../aansluiten/eigen-omgeving.md).
