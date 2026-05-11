<html lang="fr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Parsing ! </title>
	<link href="bootstrap/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  </head>
  <body>
  
  <?php
class PageParser {
    private string $html;

    public function __construct(string $html) {
        $this->html = $html;
    }

    public function getTitre(): ?string {
        preg_match('/<title>(.*?)<\/title>/i', $this->html, $matches);
        return $matches[1] ?? null;
    }
	
	
public function getEventSeriesUrl(): ?string
/**
 * Extrait l'URL principale de l'EventSeries depuis un élément <link>
 * portant itemprop="url", enfant du conteneur itemtype="https://schema.org/EventSeries".
 * La valeur est dans l'attribut href.
 *
 * @return string|null  L'URL de la série, ou null si absente
 */
{
    preg_match(
        '/itemtype=["\']https:\/\/schema\.org\/EventSeries["\'][^>]*>.*?<link[^>]+itemprop=["\']url["\'][^>]+href=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

	

	public function getAllNames(): array
		/**
		 * Extrait toutes les valeurs textuelles des itemprop="name" trouvés dans le HTML,
		 * quelle que soit la balise porteuse (h1, h2, span, div…).
		 *
		 * Utile ici car la page contient plusieurs "name" : le nom de la série,
		 * des lieux, des organisateurs, des offres, etc.
		 *
		 * @return array  Tableau indexé de toutes les valeurs name trouvées
		 */
	{
		  preg_match_all('/<[^>]+itemprop=["\']name["\'][^>]*>([^<]+)</i', $this->html, $matches);
		return array_values(array_filter(array_map('trim', $matches[1])));
	}
	
	public function getEventSeriesDescription(): ?string{
		// On s'assure d'être dans le contexte itemtype="https://schema.org/EventSeries"
		/**
	 * Extrait le contenu textuel de la propriété itemprop="description" appartenant
	 * à un élément parent portant itemtype="https://schema.org/EventSeries".
	 *
	 * La regex est volontairement contrainte au contexte de l'EventSeries : elle
	 * s'assure que itemprop="description" apparaît bien après l'ouverture du
	 * conteneur itemtype="https://schema.org/EventSeries", évitant ainsi de
	 * capturer une description issue d'un sous-objet imbriqué (ex. une Organization
	 * ou une Place qui aurait aussi une description).
	 *
	 * La balise porteuse peut être n'importe quel élément HTML (p, span, div, h1…),
	 * ce qui est conforme à la spécification Microdata.
	 *
	 * @return string|null  Le texte de la description, ou null si absent
	 */
		preg_match(
			'/itemtype=["\']https:\/\/schema\.org\/EventSeries["\'][^>]*>.*?<[^>]+itemprop=["\']description["\'][^>]*>([^<]+)</is',
			$this->html,
			$matches
		);

		return isset($matches[1]) ? trim($matches[1]) : null;
	}

    public function getAllItemprop(): array {
		/**
		* Extrait tous les itemprop présents dans le HTML et retourne leurs valeurs.
		*
		* Parcourt le HTML à la recherche de toutes les formes possibles de propriétés
		* Schema.org (itemprop), en couvrant six cas syntaxiques distincts :
		*
		*  - Cas 1 : <meta itemprop="x" content="y"/>
		*    La propriété et sa valeur sont dans les attributs itemprop et content,
		*    dans cet ordre.
		*
		*  - Cas 2 : <meta content="y" itemprop="x"/>
		*    Même chose mais avec les attributs dans l'ordre inverse.
		*    Les deux cas sont nécessaires car l'ordre des attributs HTML est libre.
		*
		*  - Cas 3 : <span itemprop="x">valeur</span> (et autres balises texte)
		*    La valeur est le contenu textuel de la balise. Les balises vides sont ignorées.
		*    Balises supportées : span, div, h1, h2, h3, p, a, link.
		*
		*  - Cas 4 : <link itemprop="x" href="y"/>
		*    La valeur est l'URL contenue dans l'attribut href.
		*
		*  - Cas 5 : <img itemprop="x" src="y"/>
		*    La valeur est l'URL de l'image contenue dans l'attribut src.
		*
		*  - Cas 6 : <div itemprop="x" itemscope itemtype="y"/>
		*    Conteneurs imbriqués : la valeur extraite est l'URL du type Schema.org
		*    (itemtype), ce qui permet d'identifier les sous-objets structurés.
		*
		* Les valeurs multiples pour un même itemprop (ex. plusieurs "performer")
		* sont regroupées dans un tableau via ajouterValeur().
		*
		* @return array  Tableau associatif [nomPropriété => valeur|valeur[]]
		*/
        $result = array();

        // Cas 1 : <meta itemprop="x" content="y"/>
        preg_match_all('/<meta[^>]+itemprop=["\']([^"\']+)["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/i', $this->html, $matches1, PREG_SET_ORDER);
        foreach ($matches1 as $m) {
            $this->ajouterValeur($result, $m[1], $m[2]);
        }

        // Cas 2 : <meta content="y" itemprop="x"/> (ordre inversé)
        preg_match_all('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+itemprop=["\']([^"\']+)["\'][^>]*>/i', $this->html, $matches2, PREG_SET_ORDER);
        foreach ($matches2 as $m) {
            $this->ajouterValeur($result, $m[2], $m[1]);
        }

        // Cas 3 : <span itemprop="x">valeur</span> (et autres balises texte)
        preg_match_all('/<(span|div|h1|h2|h3|p|a|link)[^>]+itemprop=["\']([^"\']+)["\'][^>]*>([^<]*)</i', $this->html, $matches3, PREG_SET_ORDER);
        foreach ($matches3 as $m) {
            $valeur = trim($m[3]);
            if ($valeur !== '') {
                $this->ajouterValeur($result, $m[2], $valeur);
            }
        }

        // Cas 4 : <link itemprop="x" href="y"/>
        preg_match_all('/<link[^>]+itemprop=["\']([^"\']+)["\'][^>]+href=["\']([^"\']*)["\'][^>]*>/i', $this->html, $matches4, PREG_SET_ORDER);
        foreach ($matches4 as $m) {
            $this->ajouterValeur($result, $m[1], $m[2]);
        }

        // Cas 5 : <img itemprop="x" src="y"/>
        preg_match_all('/<img[^>]+itemprop=["\']([^"\']+)["\'][^>]+src=["\']([^"\']*)["\'][^>]*>/i', $this->html, $matches5, PREG_SET_ORDER);
        foreach ($matches5 as $m) {
            $this->ajouterValeur($result, $m[1], $m[2]);
        }

        // Cas 6 : <div itemprop="x" itemscope itemtype="y"> (conteneurs imbriqués)
        preg_match_all('/<[^>]+itemprop=["\']([^"\']+)["\'][^>]+itemtype=["\']([^"\']+)["\'][^>]*>/i', $this->html, $matches6, PREG_SET_ORDER);
        foreach ($matches6 as $m) {
            $this->ajouterValeur($result, $m[1], $m[2]);
        }

        return $result;
    }
	
	private function ajouterValeur(array &$result, string $cle, string $valeur): void {
	/**
	 * Ajoute une valeur dans le tableau de résultats pour une clé donnée.
	 *
	 * Gère trois cas selon l'état actuel de la clé dans le tableau :
	 *  - La clé n'existe pas encore : la valeur est stockée directement.
	 *  - La clé existe déjà et contient un tableau : la valeur est ajoutée à ce tableau.
	 *  - La clé existe déjà et contient une valeur simple : elle est convertie
	 *    en tableau contenant l'ancienne valeur et la nouvelle.
	 *
	 * Cela permet de gérer proprement les itemprop multivalués (ex. plusieurs
	 * occurrences de "performer" ou "offers" dans une même page).
	 *
	 * @param array  &$result  Tableau de résultats passé par référence
	 * @param string $cle      Nom de la propriété itemprop
	 * @param string $valeur   Valeur à associer à cette propriété
	 */
    
        if (!isset($result[$cle])) {
            $result[$cle] = $valeur;
        } elseif (is_array($result[$cle])) {
            $result[$cle][] = $valeur;
        } else {
            $result[$cle] = array($result[$cle], $valeur);
        }
    }


public function getEventSeriesImageUrl(): ?string	
	/**
 * Extrait l'URL de l'image principale de l'EventSeries depuis un élément <img>
 * portant itemprop="contentUrl", enfant du bloc itemprop="image" lui-même
 * enfant du conteneur itemtype="https://schema.org/EventSeries".
 * La valeur est dans l'attribut src.
 *
 * @return string|null  L'URL de l'image, ou null si absente
 */

{
    preg_match(
        '/itemtype=["\']https:\/\/schema\.org\/EventSeries["\'][^>]*>.*?itemprop=["\']image["\'].*?<img[^>]+itemprop=["\']contentUrl["\'][^>]+src=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getEventSeriesImageWidth(): ?string
/**
 * Extrait la largeur (width) de l'image principale de l'EventSeries
 * depuis un élément <meta itemprop="width" content="x"/>, enfant du bloc
 * itemprop="image" lui-même enfant du conteneur itemtype="https://schema.org/EventSeries".
 *
 * @return string|null  La largeur en pixels, ou null si absente
 */

{
    preg_match(
        '/itemtype=["\']https:\/\/schema\.org\/EventSeries["\'][^>]*>.*?itemprop=["\']image["\'].*?<meta[^>]+itemprop=["\']width["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getEventSeriesImageHeight(): ?string

/**
 * Extrait la hauteur (height) de l'image principale de l'EventSeries
 * depuis un élément <meta itemprop="height" content="x"/>, enfant du bloc
 * itemprop="image" lui-même enfant du conteneur itemtype="https://schema.org/EventSeries".
 *
 * @return string|null  La hauteur en pixels, ou null si absente
 */
{
    preg_match(
        '/itemtype=["\']https:\/\/schema\.org\/EventSeries["\'][^>]*>.*?itemprop=["\']image["\'].*?<meta[^>]+itemprop=["\']height["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerName(): ?string

/**
 * Extrait le nom de l'organisateur depuis itemprop="name" enfant de
 * itemprop="organizer" itemtype="https://schema.org/Organization".
 *
 * @return string|null  Le nom de l'organisateur, ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<span[^>]+itemprop=["\']name["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerUrl(): ?string
/**
 * Extrait l'URL de l'organisateur depuis itemprop="url" enfant de
 * itemprop="organizer" itemtype="https://schema.org/Organization".
 * La valeur est dans l'attribut href de la balise <link>.
 *
 * @return string|null  L'URL de l'organisateur, ou null si absente
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<link[^>]+itemprop=["\']url["\'][^>]+href=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerLogo(): ?string
/**
 * Extrait l'URL du logo de l'organisateur depuis itemprop="logo" enfant de
 * itemprop="organizer" itemtype="https://schema.org/Organization".
 * La valeur est dans l'attribut src de la balise <img>.
 *
 * @return string|null  L'URL du logo, ou null si absent
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<img[^>]+itemprop=["\']logo["\'][^>]+src=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerEmail(): ?string
/**
 * Extrait l'email de l'organisateur depuis itemprop="email" enfant de
 * itemprop="organizer" itemtype="https://schema.org/Organization".
 *
 * @return string|null  L'email de l'organisateur, ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<span[^>]+itemprop=["\']email["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerTelephone(): ?string
/**
 * Extrait le numéro de téléphone de l'organisateur depuis itemprop="telephone"
 * enfant de itemprop="organizer" itemtype="https://schema.org/Organization".
 *
 * @return string|null  Le téléphone de l'organisateur, ou null si absent
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<span[^>]+itemprop=["\']telephone["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerFaxNumber(): ?string
/**
 * Extrait le numéro de fax de l'organisateur depuis itemprop="faxNumber"
 * enfant de itemprop="organizer" itemtype="https://schema.org/Organization".
 *
 * @return string|null  Le fax de l'organisateur, ou null si absent
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<span[^>]+itemprop=["\']faxNumber["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerSameAs(): ?string
/**
 * Extrait l'URL sameAs de l'organisateur depuis itemprop="sameAs" enfant de
 * itemprop="organizer" itemtype="https://schema.org/Organization".
 * La valeur est dans l'attribut href de la balise <link>.
 *
 * @return string|null  L'URL sameAs de l'organisateur, ou null si absente
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<link[^>]+itemprop=["\']sameAs["\'][^>]+href=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerFoundingDate(): ?string
/**
 * Extrait la date de fondation de l'organisateur depuis itemprop="foundingDate"
 * enfant de itemprop="organizer" itemtype="https://schema.org/Organization".
 * La valeur est dans l'attribut content de la balise <meta>.
 *
 * @return string|null  La date de fondation (format ISO 8601), ou null si absente
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemtype=["\']https:\/\/schema\.org\/Organization["\'][^>]*>.*?<meta[^>]+itemprop=["\']foundingDate["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerContactType(): ?string
/**
 * Extrait le type de contact depuis itemprop="contactType" enfant de
 * itemprop="contactPoint" itemtype="https://schema.org/ContactPoint",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 * La valeur est dans l'attribut content de la balise <meta>.
 *
 * @return string|null  Le type de contact, ou null si absent
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']contactPoint["\"].*?itemtype=["\']https:\/\/schema\.org\/ContactPoint["\'][^>]*>.*?<meta[^>]+itemprop=["\']contactType["\'][^>]+content=["\']([^"\']*)["\'][^>]*>/is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerContactTelephone(): ?string

/**
 * Extrait le téléphone du contact depuis itemprop="telephone" enfant de
 * itemprop="contactPoint" itemtype="https://schema.org/ContactPoint",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  Le téléphone du contact, ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']contactPoint["\'].*?itemtype=["\']https:\/\/schema\.org\/ContactPoint["\'][^>]*>.*?<span[^>]+itemprop=["\']telephone["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerContactEmail(): ?string

/**
 * Extrait l'email du contact depuis itemprop="email" enfant de
 * itemprop="contactPoint" itemtype="https://schema.org/ContactPoint",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  L'email du contact, ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']contactPoint["\'].*?itemtype=["\']https:\/\/schema\.org\/ContactPoint["\'][^>]*>.*?<span[^>]+itemprop=["\']email["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerStreetAddress(): ?string
/**
 * Extrait la rue depuis itemprop="streetAddress" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  La rue, ou null si absente
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']streetAddress["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerPostOfficeBoxNumber(): ?string
/**
 * Extrait le numéro de boite postale depuis itemprop="postOfficeBoxNumber" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  Le numéro de boite postale, ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']postOfficeBoxNumber["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerAddressLocality(): ?string
/**
 * Extrait la ville depuis itemprop="addressLocality" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  La ville, ou null si absente
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']addressLocality["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerAddressRegion(): ?string
/**
 * Extrait la région depuis itemprop="addressRegion" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  La région, ou null si absente
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']addressRegion["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

public function getOrganizerPostalCode(): ?string
/**
 * Extrait le code postal depuis itemprop="postalCode" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  Le code postal, ou null si absent
 */

{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']postalCode["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}


public function getOrganizerAddressCountry(): ?string
/**
 * Extrait le pays depuis itemprop="addressCountry" enfant de
 * itemprop="address" itemtype="https://schema.org/PostalAddress",
 * lui-même enfant de itemprop="organizer" enfant de l'EventSeries.
 *
 * @return string|null  Le pays (code ISO), ou null si absent
 */
{
    preg_match(
        '/itemprop=["\']organizer["\'].*?itemprop=["\']address["\'].*?itemtype=["\']https:\/\/schema\.org\/PostalAddress["\'][^>]*>.*?<span[^>]+itemprop=["\']addressCountry["\'][^>]*>([^<]+)</is',
        $this->html,
        $matches
    );
    return isset($matches[1]) ? trim($matches[1]) : null;
}

	public function getDataAttribute(string $attributName): ?string
	{
		/**
		 * Extrait la valeur d'un attribut data-* depuis le HTML brut.
		 *
		 * Les attributs data-* permettent d'ajouter des métadonnées personnalisées
		 * (hors norme Schema.org) directement sur la balise racine itemscope,
		 * sans interférer avec les itemprop standards.
		 *
		 * Cette méthode est générique : plutôt que d'écrire une méthode par attribut
		 * (getVersionNorme(), getURLDescriptionNorme(), etc.), un seul appel suffit
		 * quel que soit l'attribut data-* ciblé.
		 *
		 * Exemple d'utilisation :
		 *   $parser->getDataAttribute('data-versionNorme')
		 *   $parser->getDataAttribute('data-URLdescriptionNorme')
		 *
		 * @param string $attributName  Nom complet de l'attribut (ex. "data-versionNorme")
		 * @return string|null          La valeur de l'attribut, ou null si absent
		 */
		preg_match('/\s' . preg_quote($attributName, '/') . '=["\']([^"\']*)["\']/', $this->html, $matches);
		return $matches[1] ?? null;
	}
}

$ch = curl_init("http://lhuillier.seb.free.fr/demoEvt/pagePleineDeMeta.html");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$html = curl_exec($ch);

if (curl_errno($ch)) {
    die("Erreur cURL : " . curl_error($ch));
}

$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200 || empty($html)) {
    die("Impossible de récupérer la page (code HTTP : $httpCode)");
}

$parser = new PageParser($html);

echo "Titre : " 				. $parser->getTitre() 									. "<br><br>";
echo "Version norme : " 		. $parser->getDataAttribute('data-versionNorme') 		. "<br>";
echo "URL description norme : " . $parser->getDataAttribute('data-URLdescriptionNorme') . "<br>";
echo "Version norme : " 		. $parser->getEventSeriesDescription() 					. "<br>";
echo "EventSeriesURL : " 		. $parser->getEventSeriesURL() 							. "<br>";
echo "<hr>Image : "  			. $parser->getEventSeriesImageUrl()    					. "<br>";
echo "Largeur : "    			. $parser->getEventSeriesImageWidth()  					. "px<br>";
echo "Hauteur : "    			. $parser->getEventSeriesImageHeight() 					. "px<br>";
echo "Organisateur : "      	. $parser->getOrganizerName()        					. "<br>";
echo "URL : "                   . $parser->getOrganizerUrl()         					. "<br>";
echo "Logo : "                  . $parser->getOrganizerLogo()        					. "<br>";
echo "Email : "                 . $parser->getOrganizerEmail()       					. "<br>";
echo "Téléphone : "             . $parser->getOrganizerTelephone()   					. "<br>";
echo "Fax : "                   . $parser->getOrganizerFaxNumber()   					. "<br>";
echo "SameAs : "                . $parser->getOrganizerSameAs()      					. "<br>";
echo "Date de fondation : "     . $parser->getOrganizerFoundingDate()					. "<br>";
echo "<hr>Contact type : "      . $parser->getOrganizerContactType()      				. "<br>";
echo "Contact téléphone : "     . $parser->getOrganizerContactTelephone() 				. "<br>";
echo "Contact email : "         . $parser->getOrganizerContactEmail()     				. "<br>";
echo "<hr>Rue : "           	. $parser->getOrganizerStreetAddress()      			. "<br>";
echo "Boite postale : "     	. $parser->getOrganizerPostOfficeBoxNumber() 			. "<br>";
echo "Ville : "             	. $parser->getOrganizerAddressLocality()     			. "<br>";
echo "Région : "            	. $parser->getOrganizerAddressRegion()      			. "<br>";
echo "Code postal : "       	. $parser->getOrganizerPostalCode()          			. "<br>";
echo "Pays : "              	. $parser->getOrganizerAddressCountry()      			. "<br>";

/*foreach($parser->getAllNames() as $N)
echo "Name : " . $N . "<br>";*/

echo "<hr><b>Tous les itemprop :</b><br>";
echo "<pre>";
print_r($parser->getAllItemprop());
echo "</pre>";
?>

	</body>
	</html>