# Phase 3B Health Provider Documentation

## WHO Disease Outbreak News (automated)

- Official listing: https://www.who.int/emergencies/disease-outbreak-news/
- API documentation: https://www.who.int/api/news/diseaseoutbreaknews/sfhelp
- Collection endpoint: https://www.who.int/api/news/diseaseoutbreaknews
- Documented fields include unique item ID, publication date, URL name, title, summary, overview and default URL.
- Refresh cadence: one hour; provider response cached for one hour.
- Access: no API key is specified in the published collection documentation.
- Use: import as draft only. The API does not supply a reliable destination association or a universal numeric travel advisory level.
- Limitation: WHO explains that Disease Outbreak News is not an exhaustive list of all public-health events it responds to.

## CDC Travelers' Health Notices (manual curation)

- Official RSS information page: https://wwwnc.cdc.gov/travel/page/rss
- Feed URL: https://wwwnc.cdc.gov/travel/rss/notices.xml
- Use: administrator opens the official notice, verifies the current notice text and destination, and manually enters the advisory in the admin form. No page scraping or unsupported CDC API contract is used.

## WHO regional and national authorities (manual curation)

Use the relevant official regional/national health authority publication page and source URL. Only enter advisories that can be independently reviewed. The application does not claim an automated feed for these authorities in Phase 3B.

## Attribution and interpretation

Each public advisory links to its issuing organization and source URL. The score is an application-defined heuristic; it is not an official rating issued by WHO, CDC or a national health authority. Confirm current source terms and attribution requirements before wider redistribution or commercial use.
