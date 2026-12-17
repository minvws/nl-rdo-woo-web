# Bestuursorganen

```{toctree}
:maxdepth: 2
:caption: Inhoudsopgave
```
  
:::{admonition} Note
:class: note
Deze pagina is alleen beschikbaar voor Tenantbeheerders.
:::

Tijdens het publiceren kan meegegeven worden welk bestuursorgaan verantwoordelijk is voor de betreffende publicatie.
Dit zal dan zichtbaar zijn op de publicatie zelf, en er kan op gefilterd worden tijdens het zoeken.
Een bestuursorgaan moet, na het aanmaken, gekoppeld worden aan een organisatie voordat deze beschikbaar is tijdens het publiceren. Dit kan via het menu ['Organisaties'](organisaties.md).

Via 'Bestuursorganen' in het menu onder **Beheer** is het mogelijk om de lijst van beschikbare bestuursorganen te beheren.

![screenshot van beheerpagina van bestuursorganen](img/bestuursorganen1.png)

## Nieuw bestuursorgaan aanmaken of wijzigen

Via de knop 'Nieuw bestuursorgaan aanmaken' kan je een nieuw bestuursorgaan toevoegen. Het wijzigen van een bestuursorgaan gaat door op een bestaand bestuursorgaan te klikken, je krijgt dan hetzelfde formulier te zien.

![screenshot van nieuw bestuurorgaan pagina](img/bestuursorganen2.png)

### Velden van een bestuursorgaan

| Veld                            | Verplicht |
|---------------------------------|-----------|
| Naam                            | Ja        |
| Afkorting                       | Nee       |
| URL landingspagina              | Ja        |
| Zichtbaar op de website         | Nee       |
| Tekst over contact opnemen      | Nee       |
| Tekst over verantwoordelijkheid | Nee       |

Hieronder lichten we ieder veld toe.

#### Naam

De volledige naam van het bestuursorgaan.

#### Afkorting

Optioneel kan je een afkorting meegeven. Deze wordt getoond bij de zoekfilters en in het overzicht van alle bestuursorganen, gecombineerd met de volledige naam.

#### URL landingspagina

Deze naam wordt gebruikt om de volledige URL van de landingspagina te maken. Als je hier bijv `abc` invult, zal de URL worden {{ portal_name }}/abc.
Let er op dat de URL pas werkt als het vinkje 'Zichtbaar op de website' is aangevinkt.

#### Zichtbaar op de website

Door 'Zichtbaar op de website' aan te vinken zal de landingspagina aangezet worden en is dit bestuursorgaan ook te zien op de pagina 'Bekijk per bestuursorgaan'.

#### Tekst over contact opnemen

Optioneel. Deze tekst wordt op de publieke website getoond bij documenten waarin gegevens zijn gelakt, bijvoorbeeld met
contactgegevens voor vragen of opmerkingen. Laat je het veld leeg, dan wordt een standaardtekst met de naam van het
bestuursorgaan getoond.

#### Tekst over verantwoordelijkheid

Optioneel. Deze tekst wordt als melding getoond op de pagina van een **Woo-besluit** en de documenten daarvan,
bijvoorbeeld om aan te geven dat het besluit niet onder de verantwoordelijkheid van het bestuursorgaan valt.

## Landingspagina wijzigen

Organisatiebeheerders en contentbeheerders vinden de landingspagina's in het menu onder **Content** >
'Landingspagina's'. Tenantbeheerders kunnen ook de knop 'Wijzig landingspagina' bij een bestuursorgaan gebruiken.

De knop 'Wijzig landingspagina' is alleen zichtbaar bij bestaande bestuursorganen, dus voor een nieuw bestuursorgaan zal je deze eerst moeten opslaan en vervolgens weer openen.
Deze knop brengt je naar een scherm waar je de landingspagina titel en omschrijving kunt wijzigen.
De landingspagina is zichtbaar als je via de 'Bekijk per bestuursorgaan' pagina naar het betreffende bestuursorgaan navigeert.

![screenshot van het scherm om de landingspagina te wijzigen](img/bestuursorganen3.png)

### Velden van de landingspagina

| Veld         | Verplicht |
|--------------|-----------|
| Titel        | Ja        |
| Omschrijving | Nee       |
| Logo         | Nee       |

Hieronder lichten we ieder veld toe.

#### Titel

De titel die wordt getoond op de landingspagina. Je kunt hier alleen maar tekst gebruiken, geen andere opmaak zoals links of vetgedrukt.

Ons advies is om in de titel van de landingspagina minimaal de naam van de organisatie op te nemen.

#### Omschrijving

Optioneel kan een omschrijving worden toegevoegd.
Deze kan uit meerdere regels bestaan en er kan gebruik gemaakt worden van een gelimiteerde set aan opmaakmogelijkheden, zoals aangegeven op de pagina.
Onderaan het tekstveld is het mogelijk om een voorbeeld te zien van hoe de tekst er op de website uit zal gaan zien.

#### Logo

Optioneel kan er ook een logo getoond worden op de landingspagina. Deze kan toegevoegd worden door op het tabblad Logo te klikken.
Hier kan dan een .svg bestand geüpload worden, de maximale toegestane bestandsgrootte is 10mb.
