INSERT INTO data_sources(code,name,provider_name,risk_category_id,provider_url,documentation_url,attribution_text,is_active)
SELECT 'open_meteo_weather','Open-Meteo Weather','Open-Meteo',id,'https://api.open-meteo.com/v1/forecast','https://open-meteo.com/en/docs','Weather data by Open-Meteo; CC BY 4.0. Non-commercial free tier only.',1 FROM risk_categories WHERE code='weather'
ON DUPLICATE KEY UPDATE name=VALUES(name),provider_name=VALUES(provider_name);
INSERT INTO data_sources(code,name,provider_name,risk_category_id,provider_url,documentation_url,attribution_text,is_active)
SELECT 'usgs_earthquakes','USGS Earthquake Catalog','United States Geological Survey',id,'https://earthquake.usgs.gov/fdsnws/event/1/query','https://earthquake.usgs.gov/fdsnws/event/1/appli','Earthquake information from USGS ComCat.',1 FROM risk_categories WHERE code='disaster'
ON DUPLICATE KEY UPDATE name=VALUES(name),provider_name=VALUES(provider_name);
INSERT INTO data_sources(code,name,provider_name,risk_category_id,provider_url,documentation_url,attribution_text,is_active)
SELECT 'who_outbreak_news','WHO Disease Outbreak News','World Health Organization',id,'https://www.who.int/api/news/diseaseoutbreaknews','https://www.who.int/api/news/diseaseoutbreaknews/sfhelp','WHO Disease Outbreak News; not a comprehensive destination advisory.',1 FROM risk_categories WHERE code='health'
ON DUPLICATE KEY UPDATE name=VALUES(name),provider_name=VALUES(provider_name);
INSERT INTO data_sources(code,name,provider_name,risk_category_id,provider_url,documentation_url,attribution_text,is_active)
SELECT 'government_advisories','Configured government travel advisory','Configured official government source',id,NULL,NULL,'Configure and verify an official government advisory API before use.',0 FROM risk_categories WHERE code='political'
ON DUPLICATE KEY UPDATE name=VALUES(name),provider_name=VALUES(provider_name);
