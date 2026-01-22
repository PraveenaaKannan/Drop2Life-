import 'package:flutter/material.dart';
import 'package:carousel_slider/carousel_slider.dart';
import 'login_screen.dart' as pump;       // Pump Operator Login
import 'technician_login.dart' as tech;  // Technician Login

class HomeScreen extends StatelessWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final List<String> carouselImages = [
      "assets/banner1.png",
      "assets/banner2.png",
      "assets/banner3.png",
    ];

    return Scaffold(
      backgroundColor: Colors.blue[50],
      appBar: AppBar(
        backgroundColor: Colors.blue[800],
        title: const Text("Drop2Life"),
        centerTitle: true,
      ),
      body: SingleChildScrollView(
        child: Column(
          children: [
            const SizedBox(height: 20),
            CarouselSlider(
              options: CarouselOptions(
                height: 280,
                autoPlay: true,
                enlargeCenterPage: true,
                aspectRatio: 16 / 9,
              ),
              items: carouselImages.map((path) {
                return ClipRRect(
                  borderRadius: BorderRadius.circular(15),
                  child: Image.asset(path, fit: BoxFit.cover, width: double.infinity),
                );
              }).toList(),
            ),
            Padding(
              padding: const EdgeInsets.all(24.0),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Image.asset("assets/water.png", height: 100, width: 100),
                  const SizedBox(height: 20),
                  const Text(
                    "Welcome to Drop2Life 💧",
                    style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: Colors.black87),
                  ),
                  const SizedBox(height: 40),
                  ElevatedButton.icon(
                    icon: const Text("💧", style: TextStyle(fontSize: 20)),
                    style: ElevatedButton.styleFrom(
                        minimumSize: const Size(double.infinity, 50),
                        backgroundColor: Colors.blue[700]),
                    onPressed: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const pump.PumpOperatorLoginScreen()),
                      );
                    },
                    label: const Text("Pump Operator Login", style: TextStyle(fontSize: 18)),
                  ),
                  const SizedBox(height: 15),
                  OutlinedButton.icon(
                    icon: const Text("🧰", style: TextStyle(fontSize: 20)),
                    style: OutlinedButton.styleFrom(
                        minimumSize: const Size(double.infinity, 50),
                        side: BorderSide(color: Colors.blue.shade700)),
                    onPressed: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (_) => const tech.TechnicianLoginScreen()),
                      );
                    },
                    label: const Text("Technician Login", style: TextStyle(fontSize: 18)),
                  ),
                  const SizedBox(height: 15),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
