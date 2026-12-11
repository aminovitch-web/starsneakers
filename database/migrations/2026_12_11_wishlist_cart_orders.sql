-- Extension des tables fournies pour rattacher favoris, panier et commandes
-- aux utilisateurs et aux produits sans supprimer les données existantes.

ALTER TABLE orders
    ADD COLUMN user_id INT(10) UNSIGNED NULL AFTER id,
    ADD KEY idx_orders_user_date (user_id, order_date),
    ADD CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE;

ALTER TABLE carts
    DROP FOREIGN KEY carts_ibfk_1,
    DROP INDEX order_id,
    MODIFY order_id INT(10) UNSIGNED NULL,
    ADD COLUMN user_id INT(10) UNSIGNED NULL AFTER id,
    ADD COLUMN product_id INT(10) UNSIGNED NULL AFTER user_id,
    ADD KEY idx_carts_user_open (user_id, order_id),
    ADD KEY idx_carts_product (product_id),
    ADD CONSTRAINT fk_carts_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_carts_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON DELETE CASCADE,
    ADD CONSTRAINT fk_carts_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON DELETE CASCADE;
