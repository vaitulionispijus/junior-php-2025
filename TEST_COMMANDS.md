# Testų vykdymo komandos

## Vykdyti visus testus
```bash
docker compose exec php vendor/bin/phpunit
```

## Vykdyti konkretų testų failą

### BlacklistController testai
```bash
docker compose exec php vendor/bin/phpunit tests/Controller/BlacklistControllerTest.php
```

### IpController testai
```bash
docker compose exec php vendor/bin/phpunit tests/Controller/IpControllerTest.php
```

### IpInfoService testai
```bash
docker compose exec php vendor/bin/phpunit tests/Service/IpInfoServiceTest.php
```

## Vykdyti vieną konkretų testą (metodą)

### Pavyzdys: testAddToBlacklistSuccess iš BlacklistController
```bash
docker compose exec php vendor/bin/phpunit --filter testAddToBlacklistSuccess
```

### Pavyzdys: testGetIpInfoWithNewIp iš IpInfoService
```bash
docker compose exec php vendor/bin/phpunit --filter testGetIpInfoWithNewIp
```

### Pavyzdys: testDeleteIpSuccess iš IpController
```bash
docker compose exec php vendor/bin/phpunit --filter testDeleteIpSuccess
```

## Vykdyti visus testus konkretaus kontrolerio klasėje

### Visi BlacklistController testai
```bash
docker compose exec php vendor/bin/phpunit --filter BlacklistControllerTest
```

### Visi IpController testai
```bash
docker compose exec php vendor/bin/phpunit --filter IpControllerTest
```

## Vykdyti visus testus konkrečiame kataloge

### Visi Controller testai
```bash
docker compose exec php vendor/bin/phpunit tests/Controller/
```

### Visi Service testai
```bash
docker compose exec php vendor/bin/phpunit tests/Service/
```

### Visi Entity testai
```bash
docker compose exec php vendor/bin/phpunit tests/Entity/
```

## Su verbose output (daugiau informacijos)
```bash
docker compose exec php vendor/bin/phpunit --verbose tests/Controller/BlacklistControllerTest.php
```

## Su test coverage
```bash
docker compose exec php vendor/bin/phpunit --coverage-html coverage tests/Controller/BlacklistControllerTest.php
```

## Parodyti tik testų sąrašą (nevykdyti)
```bash
docker compose exec php vendor/bin/phpunit --list-tests tests/Controller/BlacklistControllerTest.php
```

