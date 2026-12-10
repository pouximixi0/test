ALTER TABLE client ADD token_reinit CHAR(64) NULL, ADD token_expiration DATETIME NULL;
ALTER TABLE adresse MODIFY id_adresse INT NOT NULL AUTO_INCREMENT;
ALTER TABLE commandes MODIFY id_commande INT NOT NULL AUTO_INCREMENT, ADD type_carte VARCHAR(30) NULL, ADD carte_fin CHAR(4) NULL;
ALTER TABLE ligne_commande MODIFY id_produit VARCHAR(50) NOT NULL;
