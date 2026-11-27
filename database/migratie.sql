-- Migratie voor de interactieve Oudegracht-applicatie.
-- Voer dit bestand EENMALIG uit nadat je database-utrechts-archief.sql hebt geimporteerd.
USE utrechts_archief;

ALTER TABLE stories
 ADD COLUMN nr VARCHAR(10) DEFAULT NULL,
 ADD COLUMN is_bridge TINYINT(1) NOT NULL DEFAULT 0,
 ADD COLUMN start_seconds INT UNSIGNED NOT NULL DEFAULT 0,
 ADD COLUMN title_en VARCHAR(200) DEFAULT NULL,
 ADD COLUMN description_en TEXT,
 ADD COLUMN alt_text TEXT,
 ADD COLUMN alt_text_en TEXT,
 ADD COLUMN qr_url VARCHAR(500) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS story_images (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 story_id INT UNSIGNED NOT NULL,
 file_path VARCHAR(500) DEFAULT NULL,
 caption VARCHAR(255) DEFAULT NULL,
 archive_id VARCHAR(64) DEFAULT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 CONSTRAINT fk_img_story FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO settings (setting_key, setting_value) VALUES ('colofon', ''), ('idle_seconds', '60') ON DUPLICATE KEY UPDATE setting_key = setting_key;

-- De twee voorbeeldverhalen vervangen door de plekken uit het bronmateriaal.
DELETE FROM stories WHERE title IN ('Welkom in het verhaal van Utrecht','Utrecht door de jaren heen');

INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Gaardbrug','Gaardbrug','De Gaardbrug is een van de bruggen over de Utrechtse Oudegracht en ontleent haar naam aan de vroegere bisschoppelijke tuin, die ook wel de ‘gaard’ werd genoemd. Vanaf de brug is er zicht op de Oudegracht en de Domtoren, dit maakt het een populaire plek om foto’s te maken.','The Gaardbrug is one of the bridges over Utrecht’s Oudegracht. It is named after the former bishop’s garden, also called the ‘gaard’. From the bridge you can see the Oudegracht and the Domtoren, which makes it a popular spot for photos.','De boot vaart onder een stenen boogbrug door. Daarachter ligt de gracht met huizen aan beide kanten.','The boat passes under a stone arched bridge. Beyond it the canal runs between houses on both sides.','1',1,0,1,1,'https://hetutrechtsarchief.nl/beeld/E154E77CBAE1BBADE0538F04000A554F');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'E154E77CBAE1BBADE0538F04000A554F',1);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'0B35692A2EFE5C49924AB82E3B6FEA43',2);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Werven en werfkelders','Wharves and wharf cellars','Langs de gracht zie je de bijzondere combinatie van een hoger gelegen straat en een lager gelegen werf aan het water. Handelaren gebruikten de werfkelders om goederen op te slaan en rechtstreeks vanaf schepen aan te voeren. Zo groeide de Oudegracht uit tot een belangrijke handelsroute door de stad.','Along the canal you see the special combination of a higher street and a lower wharf at the water’s edge. Merchants used the wharf cellars to store goods and to unload them straight from ships. This is how the Oudegracht grew into an important trade route through the city.','Je vaart over de gracht met bomen aan de oever. In de verte ligt de volgende brug.','You sail along the canal with trees on the bank. The next bridge lies in the distance.','1a',0,10,2,1,'https://hetutrechtsarchief.nl/beeld/17304FEB14DD50B580B52031DBDAE08C');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'17304FEB14DD50B580B52031DBDAE08C',1);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Café De Postillon','Café De Postillon (Gaardbrug OG 148)','Hier ontbreekt de tekst in het bronmateriaal. Vul deze in via het CMS.','The source material has no text here. Fill it in via the CMS.','Hoge kademuren en huizen aan het water. Een brug komt langzaam dichterbij.','High quay walls and houses by the water. A bridge slowly comes closer.','1b',0,22,3,1,'https://hetutrechtsarchief.nl/beeld/FF48325FF02695B5E0538F04000A4889');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'FF48325FF02695B5E0538F04000A4889',1);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Lijnmarkt / Lichte Gaard','Lijnmarkt / Lichte Gaard','Hier ontbreekt de tekst in het bronmateriaal. Vul deze in via het CMS.','The source material has no text here. Fill it in via the CMS.','Een brede stenen brug met twee bogen komt in zicht, met huizen op de oever.','A wide stone bridge with two arches comes into view, with houses on the bank.','1c',0,36,4,1,'https://hetutrechtsarchief.nl/beeld/B92A187339A5B6C3E0534701000ABA07');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'B92A187339A5B6C3E0534701000ABA07',1);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'74208D558E535B50BA7C6690258D82BD',2);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'FCC5D27D5122834BE0538F04000A363D',3);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Maartensbrug','Maartensbrug','De Maartensbrug is de oudste brug over de Utrechtse Oudegracht. De brug werd oorspronkelijk de Borchbrug genoemd, omdat hij toegang gaf tot de bisschoppelijke burcht op de plek van het huidige Domplein. De eerste stenen brug werd in 1404 gebouwd en in 1906 verbreed om ruimte te maken voor het toenemende verkeer en de paardentram. De huidige naam verwijst naar Sint-Maarten, de beschermheilige van Utrecht.','The Maartensbrug is the oldest bridge over Utrecht’s Oudegracht. It was originally called the Borchbrug because it gave access to the bishop’s castle on the site of today’s Domplein. The first stone bridge was built in 1404 and widened in 1906 to make room for growing traffic and the horse tram. The current name refers to Saint Martin, patron saint of Utrecht.','Mensen staan op de brug en kijken over de leuning. Daarna vaar je onder de grote boog door.','People stand on the bridge looking over the railing. Then you sail under the large arch.','2',1,46,5,1,'https://hetutrechtsarchief.nl/beeld/C744769E072555D49E2E03E92DBCB604');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'C744769E072555D49E2E03E92DBCB604',1);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'62665B8EA2525EC3A01EDA19075CF809',2);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'B2BD88E3DE5B2173E0534701000A486F',3);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Vismarkt','Vismarkt','De Vismarkt is de oudste markt van Utrecht. Al eeuwenlang wordt op het gedeelte van de Oudegracht tussen de Stadhuisbrug en de Maartensbrug vis verhandeld. Dit deel van de gracht ontleent zijn naam dan ook aan de markt.','The Vismarkt is Utrecht’s oldest market. For centuries fish has been traded on the stretch of the Oudegracht between the Stadhuisbrug and the Maartensbrug. This part of the canal is named after the market.','Smalle, hoge huizen met bogen aan het water. In de verte ligt weer een brug.','Tall narrow houses with arches by the water. Another bridge lies in the distance.','2a',0,66,6,1,'https://hetutrechtsarchief.nl/beeld/72DD2DCB9BAC546FBBBCF5C1111CC735');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'72DD2DCB9BAC546FBBBCF5C1111CC735',1);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Kalisbrug','Kalisbrug','De Kalisbrug, ook wel Visbrug genoemd, vormde een belangrijk onderdeel van de Vismarkt en diende als visafslag. Wanneer er voldoende vis was aangevoerd, kondigde de stadsomroeper de verkoop aan. De vis werd vers gehouden in viskaren die in de gracht hingen en verkocht vanaf visbanken op de brug. De traditionele vismarkt verdween aan het begin van de 20e eeuw, maar in de winkels aan de Vismarkt bleven nog lange tijd visverkopers actief. De laatste traditionele viswinkel sloot in 1970.','The Kalisbrug, also called the Visbrug, was an important part of the Vismarkt and served as the fish auction. When enough fish had arrived, the town crier announced the sale. The fish was kept fresh in fish baskets hanging in the canal and sold from fish stalls on the bridge. The traditional fish market disappeared in the early 20th century, but fishmongers stayed active in the shops on the Vismarkt for a long time. The last traditional fish shop closed in 1970.','Je nadert een stenen brug en vaart in het donker onder de boog door.','You approach a stone bridge and sail into the dark under the arch.','3',1,98,7,1,'https://hetutrechtsarchief.nl/beeld/452C4EF2E0F15EDA9ACADF86F8E57F51');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'452C4EF2E0F15EDA9ACADF86F8E57F51',1);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'B92F162A1FAB12C0E0534701000A2676',2);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'B92C390A7BF7CB12E0534701000AB712',3);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Stadhuisbrug','Stadhuisbrug','De Stadhuisbrug dankt haar naam aan het Utrechtse stadhuis dat direct aan de brug ligt. Op deze plek zetelde het stadsbestuur al vanaf de 14e eeuw. De brug ontstond in de 16e eeuw, toen twee bestaande bruggen, de Broodbrug en de Huidenbrug, met elkaar werden verbonden en overkluisd. Het plein dat hierdoor ontstond, werd gebruikt voor openbare afkondigingen van besluiten van het stadsbestuur en kreeg later de naam Stadhuisbrug.','The Stadhuisbrug is named after Utrecht’s city hall, which stands right beside the bridge. The city government has sat here since the 14th century. The bridge came into being in the 16th century, when two existing bridges, the Broodbrug and the Huidenbrug, were joined and vaulted over. The square this created was used for public announcements of city council decisions and was later named Stadhuisbrug.','Een brug met een overkapping erboven komt in beeld. Daarna wordt het even donker onder de boog.','A bridge with a canopy above it comes into view. Then it goes dark under the arch.','4',1,114,8,1,'https://hetutrechtsarchief.nl/beeld/AA8056D41AB75229B8D85A70192C714D');
SET @sid = LAST_INSERT_ID();
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'AA8056D41AB75229B8D85A70192C714D',1);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'E368FFAC3A8A51798AB601A94CEAB7AE',2);
INSERT INTO story_images (story_id,archive_id,sort_order) VALUES (@sid,'DB73D181F47BBAE0E0538F04000AC07C',3);
INSERT INTO stories (title,title_en,description,description_en,alt_text,alt_text_en,nr,is_bridge,start_seconds,sort_order,is_published,qr_url) VALUES ('Bezembrug','Bezembrug','Hier ontbreekt de tekst in het bronmateriaal. Vul deze in via het CMS.','The source material has no text here. Fill it in via the CMS.','Je komt onder de brug uit. Voor je ligt een brug met veel mensen en een trap naar de werf.','You emerge from under the bridge. Ahead lies a bridge with many people and stairs down to the wharf.','5',1,140,9,1,NULL);
SET @sid = LAST_INSERT_ID();
