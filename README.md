## Introduction

![splitphp-logo.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/SPLIT_PHP-logo-full.png)

**_Knowing PHP should be enough!_**

**SPLIT PHP** is born from the perception that the current tools available as frameworks in the marketplace for PHP developers are hyper-complex, heavy-weighted and old-styled. This one is not MVC, but built on top of SOA (Service Oriented Architecture), which makes it more reusable, straightforward, RESTful friendly and an easy-to-go for making micro-services systems. It is designed to be simple and lean, with a low learning curve. Its mission is to be a light tool with simplified interface. Knowledge required to understand and maintain an application written with this framework is basic PHP and OOP and the only dependency to run it is PHP itself.

---

## What's New

[![Packagist Version](https://img.shields.io/packagist/v/splitphp/core.svg)](https://packagist.org/packages/splitphp/core)

> Release Date: 2026-10-13

> Last Update: 2026-12-23

🌱 Added a Seed system

🔗 Improved the endpoints, adding some cool features to it.

🚨 Added cool excpetions to create end-user-readable messages.

📡 Events now can stop propagation from within listeners, which also interrupts the very event trigger.

💡 Added some very nice helper functions.

🏢 Support for multitenancy in migrations and seeds systems.

⚙️ Support for spawning multiple parallel isolate processes that executes an arbitrary function.

🧩 Class ModLoader is now "ModsManager" and added modExists($name) static method in it.

📥 `Dao::insert()` now accepts lists of registers for inserts of batches.

**Read more in the _Release Notes.txt_ file.**

---

## Requirements

- PHP 8+ and its libs (Yes, that's all! ;P )

---

## The Concept

Why **"SPLIT"**? Firstly because the word "split" is a reference to micro-services and split systems architecture (of course you can make monoliths with it, if that's your thing). Furthermore, it is an acronym for these 5 bound concepts which are the bases that this framework leans on: **"Simplicity"**, **"Purity"**, **"Lightness"**, **"Intuitiveness"** and **"Target Mindness"**.

- **S**implicity: An engineer shall solve a problem using the simplest way possible. If there is a **simple solution that works, this is the right solution!** When it depends on tons of configurations and different files just to have an endpoint that prints out "Hello World!" on the screen, something is wrong.

- **P**urity: No tons of vendors and **no new vendor-specific syntaxes**, only the plain and good PHP and Object-Oriented Programming. A framework is intended to be a facilitator, a toolbox for a specific technology, so **the dependencies of the framework, shall be, ideally, only the technology itself**.

- **L**ightness: Related to the 2 concepts above, a **fast and light** software tool creates **cheaper and better quality** systems and avoids lots of headaches and money losses.

- **I**tuitiveness: A developer should only **have difficulties learning** how to use a lib or framework if this developer **isn't acquainted with the very technology** on which the lib or framework is based. Take the colossally successful example of _JQuery_. A dev who knows javascript, understands _JQuery_ in a matter of hours. This is tightly related to the **"Purity"** concept. If a PHP senior has to practice for weeks before becoming really comfortable using a specific PHP framework or lib, again: something is definitely not right.

- **T**arget Mindness: A framework exists as a facilitator, so allows the engineer to not have to worry about technical issues and to be able to **focus only** on building **the solutions that address the business issues** for which the system is being created.

---

## Service Oriented Architecture (SOA)

A service is basically an encapsulated piece of functionality, which is **accessible from any part within the application**. So all services are accessible to one another from within the system, but not directly from the client, who only have access to an API Layer, which acts as a "gatekeeper" to the application. The result is a pool of reusable services which can be accessed from everywhere inside the application, but with controlled external access.
![splitphp-soa-diagram.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/introduction-soa-1.png)

The **SPLIT PHP Framework** represents its API Layer as **_WebServices_**, where the applications's endpoints are defined. From within an endpoint the _WebService_ can **call services** and/or **respond to the client**. In summary, to create an API using SPLIT PHP's SOA, the dev will **create the services**, which are classes that perform the actual operations, then **register endpoints** on a _WebService_. **Simple as that!**

---

## Installation

You can get started in two ways:

### 1. Via Composer

```bash
composer create-project splitphp/starter myapp
cd myapp
```

This will install the `splitphp/core` engine and set up the basic directory structure.

### 2. Download ZIP (For non-composer users)

1. Download the latest version from this [link](https://github.com/splitphp/core/releases/latest/download/splitphp-distribution-latest.zip).
2. Extract it:

   ```bash
   unzip splitphp-distribution-latest.zip -d myapp
   cd myapp
   ```

## Directory Structure

```
myapp/
├── core/         # SplitPHP core framework
├── application/  # Application-specific code (user-defined code)
├── modules/      # Reusable scalable modules (user-defined code)
├── public/       # Web entry-point (e.g. index.php)
├── config.ini    # Configurations file
└── README.md     # This file
└── LICENSE       # MIT License file
└── console       # CLI entry-point
```

## Getting Started

1. Run **`php console setup`**, which will generate a "/config.ini" file, with some auto-settings.
2. Setup _/config.ini_ file according to your application's needs.
3. Turn on your app running the command: **`php console server:start`**.
4. Access http://localhost:8000 in the browser and you shall see the **SPLIT PHP** Welcome Page.

**Read more about it all at the [Official Documentation](http://splitphp.org/docs#getstarted)**.

_PS: The PHP's built-in server is meant to run only on dev environment. To run it properly on production, refer to the [documentation](http://splitphp.org/docs#deploy), at the section "Deploy"._

---

## Basic Usage

Your application will be basically built within the folders under _"/application/"_

![splitphp-app-dirtree.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/splitphp-dirtree.png)

- **Under _"/application/routes/"_ you create your _WebServices_, your API Layer:**

![splitphp-webservice.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/splitphp-webservice.png)

> An endpoint is composed by 3 parts:
>
> 1. A HTTP verb ("GET")
> 2. The route ("/home")
> 3. The handler function, which executes when the endpoint is accessed at the route.
>
> **In the example above, you could access that "/home" endpoint at "http://localhost:8000/site/home"**

- **Under _"/application/services/"_ you create your _Services_ on which all the magic happens. All business rules, data processing, database operations and so on, goes in the _Services_:**

![splitphp-service.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/splitphp-service.png)

- **Under _"/application/templates/"_ goes your _Views_, your HTML templates.**

![splitphp-template.png](https://splitphp-media-archive.s3.us-east-1.amazonaws.com/splitphp-template.png)

> Note that this is the template rendered in the _WebService_ in the first example, and this $data variable has the same
> name passed when it was being rendered. In these 3 examples, if you access "http://localhost:8000/site/home" you shall see
> a web page with the contents of this HTML template.

**For more information visit the [Official Documentation](http://splitphp.org/docs)**

---

## Conclusion

**SPLIT PHP** requires only PHP to run, its syntax has nothing different from the PHP proper syntax, no "special annotations" that are something more than comments, no other engines other than its own to make it work fully. A dev who knows basic PHP and Object-Oriented Programming, shall not have problems learning how to use it confidently in a short period and the applications created with it are light and fast.

Visit the **[Official Website](http://splitphp.org)** to learn more about it and build rich and modern web applications in PHP.

This framework is part of the gigantic Technology Open Source community of the world. It's free to download, use, modify and distribute. For more info about its licensing, see the _MIT LICENSE.pdf_ file.

If you are a PHP enthusiastic and liked this work, help us enlarge the community and add new features to this framework, joining us. Send me an email and I'll add you to the SPLIT PHP's Slack Channel.

Ah, if you liked the work, don't forget to **star it and follow** this repository to be up to date with our new features. Thx!

---

### Authors

- Gabriel Valentoni Guelfi(first author and founder)

  > Email: gabriel.valguelfi@gmail.com

  > Linkedin: [Gabriel Guelfi](https://br.linkedin.com/in/gabriel-valentoni-guelfi-30ba8b4b)

---

## Acknowledgments

- [João Paulo Varandas](https://www.linkedin.com/in/joaovarandas/), my former boss and the author of **[inPaaS](https://www.inpaas.com/)**, a Low-code platform written in Java. Much of the coding interface of **SPLIT PHP** is similar to **inPaaS**. Thank you for the huge amount of knowledge.
- [João Ricardo Escribano](https://www.linkedin.com/in/joaoescribano/) my friend and another technology monster who taught me and encouraged me much. Thank you for your patience and for have showed me the world of software engineering.
- [Thiago Valentoni Guelfi](https://www.linkedin.com/in/thiago-valentoni-guelfi-198a4174/) my brother who began much earlier than myself and encouraged me to create a framework of my own, by creating his own (https://github.com/Thiagoguelfi2012/openmvc-php)
- [Ronny Amarante](https://www.linkedin.com/in/ronnyamarante/) tech leader of **inPaaS** team, also have taught me much of what I know today. Thank you!
- [Fulvius Titanero Guelfi](https://www.linkedin.com/in/fulviusguelfi/) my uncle who opened my mind many times to new programming and technology paradigms. Thank you!
- To the wide community of devs around the world who posted unaccountable amounts of knowledge for free throughout the entire network, many thanks.

---
