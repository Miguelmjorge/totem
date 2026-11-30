
USE cafeteria;

START TRANSACTION;

INSERT INTO produtos
(id_produto, nome, descricao, preco, disponivel, estoque, imagem, id_categoria)
VALUES

-- CAFÉS QUENTES

(35, 'Café Americano',
 'Espresso diluído em água quente, suave e aromático.',
 7.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSHh8bZjhOZkPzOkZPN7SFfY7wVjbcm98H2gLQSbFzdWQ&s=10',
 1),

(36, 'Flat White',
 'Café espresso com leite vaporizado e uma fina camada de espuma.',
 12.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSObZvxYxq5TsGLSN3kykqjOpVCcnWzI-O9k9HBv230oXkKWIQw4w4yCdqh0SqNnrYufxnbpQHD-pTdI_I3pKiLCuPRtvNxtLMtxavolN3t&s=10',
 1),

-- CAFÉS GELADOS

(37, 'Iced Caramel Latte',
 'Espresso com leite gelado, gelo e calda de caramelo.',
 14.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRmNSVz7BzELm2c9mTP5KeYuq0UmnFXoMYBgCFFSPuciQ&s=10',
 2),

(38, 'Frappé de Baunilha',
 'Bebida cremosa de café, leite, gelo e baunilha.',
 15.00, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQKqdCf92jhpuvhAQyXY8WRtxId-0T2cXtGai5d01cwnQ&s=10',
 2),

-- OUTRAS BEBIDAS

(39, 'Chá Gelado de Pêssego',
 'Chá refrescante com sabor de pêssego, servido com gelo.',
 8.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTG5rQokBrJNw1o4btV07_JXLm8ZFflT0mabYFtgqClhQ&s=10',
 3),

(40, 'Vitamina de Banana',
 'Banana batida com leite, cremosa e nutritiva.',
 10.00, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT3ivYQE2vYQBsjtAvjiSGOOlbDnXQufcebcxU-PZRDkQ&s=10',
 3),

-- PÃES E OMELETES

(41, 'Croissant de Manteiga',
 'Massa folhada dourada, crocante por fora e macia por dentro.',
 9.00, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSwmx3yaP8Ii9YyYjnz_Dh_yEfLQUVRaDNMpmYQhsucZw&s=10',
 4),

(42, 'Misto Quente',
 'Pão tostado na chapa com presunto e queijo derretido.',
 8.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRfFET0JKt-0IpbmlgXeJz4JN3Tdvpswanvi8SsRslrNg&s=10',
 4),

-- SALGADOS

(43, 'Enroladinho de Salsicha',
 'Massa macia assada com recheio de salsicha.',
 7.50, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQuzVCw6XzSLgA97QGSKelkM2m4EuE4_08_QHdqlWTBLA&s=10',
 5),

(44, 'Pastel Assado de Frango',
 'Massa leve e dourada recheada com frango temperado.',
 9.00, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQB7jSfmi1tbqXPygxKNIHMOLmjfGujW8FBjn69HzsUIQ&s=10',
 5),

-- BOLOS E DOCES

(45, 'Brownie de Chocolate',
 'Brownie macio por dentro com sabor intenso de chocolate.',
 11.00, 1, 50,
 '',
 6),

(46, 'Cookie de Chocolate',
 'Cookie amanteigado com gotas de chocolate.',
 7.00, 1, 50,
 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRUqnX4TbiOyNbemGV_P9hfItA-XlrgtjmuuIfRFiehHGeML86WtEHzAbh5plPeTJ2QZR84TYHS2gTDDs1vrBjHiMQoR6XckWkHS45L0F_hrg&s=10',
 6);

COMMIT;