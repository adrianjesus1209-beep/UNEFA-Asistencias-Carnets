/** Gestión académica: alta de profesor con formulario validado y listado de registrados en la sesión. */
import React, { useState } from 'react';
import { View, Text, TextInput, Pressable, ScrollView } from 'react-native';
import { UserPlus, BookOpen, Layers, CheckCircle2, AlertCircle, Eye, EyeOff } from 'lucide-react-native';
import { UnefaColors } from '@/constants/theme';
import { COURSES } from '@/constants/attendance';

const AMBER = '#b45309';

type OperationId = 'agregar-profesor' | 'asignar-materia' | 'crear-seccion';

const OPERATIONS: { id: OperationId; label: string; icon: React.ReactNode; enabled: boolean }[] = [
  { id: 'agregar-profesor', label: 'Agregar profesor', icon: <UserPlus size={18} color="#ffffff" strokeWidth={2.4} />, enabled: true },
  { id: 'asignar-materia', label: 'Asignar materia', icon: <BookOpen size={18} color={AMBER} strokeWidth={2.4} />, enabled: false },
  { id: 'crear-seccion', label: 'Crear sección', icon: <Layers size={18} color={AMBER} strokeWidth={2.4} />, enabled: false },
];

interface AddedProfessor {
  id: string;
  fullName: string;
  cedula: string;
  subject: string;
  section: string;
  email: string;
}

interface FormErrors {
  fullName?: string;
  cedula?: string;
  email?: string;
  password?: string;
}

const EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const DEFAULT_SECTION = 'D1';

export function CoordinadorGestionView() {
  const [operation, setOperation] = useState<OperationId>('agregar-profesor');

  // Formulario "Agregar profesor"
  const [fullName, setFullName] = useState('');
  const [cedula, setCedula] = useState('');
  const [subjectId, setSubjectId] = useState(COURSES[0].id);
  const [section, setSection] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [errors, setErrors] = useState<FormErrors>({});
  const [successMessage, setSuccessMessage] = useState('');
  const [addedProfessors, setAddedProfessors] = useState<AddedProfessor[]>([]);

  const selectedSubject = COURSES.find((c) => c.id === subjectId) ?? COURSES[0];
  const finalSection = section.trim() === '' ? DEFAULT_SECTION : section.trim();

  const validate = (): FormErrors => {
    const nextErrors: FormErrors = {};
    if (fullName.trim() === '') nextErrors.fullName = 'Ingresa el nombre completo.';
    if (cedula.trim() === '') nextErrors.cedula = 'Ingresa la cédula del docente.';
    if (email.trim() === '') {
      nextErrors.email = 'Ingresa el correo institucional.';
    } else if (!EMAIL_REGEX.test(email.trim())) {
      nextErrors.email = 'El formato del correo no es válido.';
    }
    if (password.length < 8) nextErrors.password = 'La contraseña debe tener al menos 8 caracteres.';
    return nextErrors;
  };

  const handleSave = () => {
    const nextErrors = validate();
    setErrors(nextErrors);
    setSuccessMessage('');

    if (Object.keys(nextErrors).length > 0) return;

    const professor: AddedProfessor = {
      id: `${Date.now()}`,
      fullName: fullName.trim(),
      cedula: cedula.trim(),
      subject: selectedSubject.name,
      section: finalSection,
      email: email.trim(),
    };

    setAddedProfessors((prev) => [...prev, professor]);
    setSuccessMessage(`Profesor registrado en ${selectedSubject.section} · Sección ${finalSection}`);

    setFullName('');
    setCedula('');
    setSection('');
    setEmail('');
    setPassword('');
    setShowPassword(false);
  };

  return (
    <View className="gap-5">
      {/* Selector de operaciones */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <View className="flex-row justify-between items-start mb-3.5">
          <View>
            <Text
              className="text-[10px] font-black tracking-widest uppercase mb-0.5"
              style={{ color: UnefaColors.blue }}>
              GESTIÓN ACADÉMICA
            </Text>
            <Text className="text-base font-black text-slate-900">Operaciones de coordinación</Text>
          </View>
          <View className="px-2 py-1 rounded-lg" style={{ backgroundColor: 'rgba(180, 83, 9, 0.1)' }}>
            <Text className="text-[11px] font-black text-amber-700">Guacara · Activo</Text>
          </View>
        </View>

        <View className="flex-row gap-2">
          {OPERATIONS.map((op) => {
            const isActive = op.id === operation && op.enabled;
            return (
              <Pressable
                key={op.id}
                disabled={!op.enabled}
                onPress={() => setOperation(op.id)}
                accessibilityRole="button"
                accessibilityState={{ selected: isActive, disabled: !op.enabled }}
                accessibilityLabel={op.enabled ? op.label : `${op.label} (próximamente)`}
                className={`flex-1 items-center justify-center gap-1.5 rounded-xl border px-2 py-3 ${
                  isActive ? 'border-transparent' : 'border-slate-200 bg-slate-50'
                } ${op.enabled ? '' : 'opacity-60'}`}
                style={isActive ? { backgroundColor: AMBER } : undefined}>
                {op.icon}
                <Text
                  numberOfLines={1}
                  className={`text-[11px] font-black ${isActive ? 'text-white' : 'text-slate-600'}`}>
                  {op.label}
                </Text>
                {!op.enabled && (
                  <Text className="text-[9px] font-bold text-slate-400">Próximamente</Text>
                )}
              </Pressable>
            );
          })}
        </View>
      </View>

      {/* Formulario: Agregar profesor */}
      <View className="bg-white rounded-[18px] p-4 border border-slate-200">
        <Text className="text-[10px] font-black tracking-widest uppercase mb-0.5" style={{ color: AMBER }}>
          NUEVO DOCENTE
        </Text>
        <Text className="text-base font-black text-slate-900 mb-3">Agregar profesor al sistema</Text>

        {successMessage ? (
          <View
            className="mb-4 flex-row items-center gap-2 rounded-xl border border-emerald-300 bg-emerald-50 p-3"
            accessibilityRole="alert">
            <CheckCircle2 size={18} color="#059669" />
            <Text className="flex-1 text-[12px] font-bold text-emerald-800">{successMessage}</Text>
          </View>
        ) : null}

        {/* Nombre completo */}
        <View className="mb-4">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">Nombre completo *</Text>
          <TextInput
            className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
            value={fullName}
            onChangeText={(value) => {
              setFullName(value);
              if (errors.fullName) setErrors((prev) => ({ ...prev, fullName: undefined }));
            }}
            autoCapitalize="words"
            accessibilityLabel="Nombre completo"
            placeholder="Ej. Prof. Ing. Elena Rivas Méndez"
            placeholderTextColor="#94a3b8"
          />
          {errors.fullName ? (
            <Text className="mt-1 text-[11px] font-bold text-unefa-red">{errors.fullName}</Text>
          ) : null}
        </View>

        {/* Cédula */}
        <View className="mb-4">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">Cédula *</Text>
          <TextInput
            className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
            value={cedula}
            onChangeText={(value) => {
              setCedula(value.replace(/[^\d.]/g, ''));
              if (errors.cedula) setErrors((prev) => ({ ...prev, cedula: undefined }));
            }}
            keyboardType="numeric"
            accessibilityLabel="Cédula"
            placeholder="Ej. 14567890"
            placeholderTextColor="#94a3b8"
          />
          {errors.cedula ? (
            <Text className="mt-1 text-[11px] font-bold text-unefa-red">{errors.cedula}</Text>
          ) : null}
        </View>

        {/* Materia */}
        <View className="mb-4">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">Materia *</Text>
          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={{ gap: 8, paddingRight: 12 }}>
            {COURSES.map((c) => {
              const isActive = c.id === subjectId;
              return (
                <Pressable
                  key={c.id}
                  onPress={() => setSubjectId(c.id)}
                  accessibilityRole="button"
                  accessibilityState={{ selected: isActive }}
                  accessibilityLabel={`Materia ${c.name}`}
                  className={`rounded-xl border px-3 py-2.5 ${
                    isActive ? 'border-transparent' : 'border-slate-200 bg-white'
                  }`}
                  style={isActive ? { backgroundColor: AMBER } : undefined}>
                  <Text
                    numberOfLines={1}
                    className={`text-[12px] font-black ${isActive ? 'text-white' : 'text-slate-600'}`}>
                    {c.name}
                  </Text>
                  <Text
                    numberOfLines={1}
                    className={`text-[10px] font-bold ${isActive ? 'text-white' : 'text-slate-400'}`}>
                    {c.section}
                  </Text>
                </Pressable>
              );
            })}
          </ScrollView>
        </View>

        {/* Sección (opcional, por defecto D1) */}
        <View className="mb-4">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">
            Sección (opcional · por defecto {DEFAULT_SECTION})
          </Text>
          <TextInput
            className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
            value={section}
            onChangeText={setSection}
            autoCapitalize="characters"
            accessibilityLabel="Sección"
            placeholder={`Ej. ${DEFAULT_SECTION}`}
            placeholderTextColor="#94a3b8"
          />
        </View>

        {/* Correo institucional */}
        <View className="mb-4">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">Correo institucional *</Text>
          <TextInput
            className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-neutral-950"
            value={email}
            onChangeText={(value) => {
              setEmail(value);
              if (errors.email) setErrors((prev) => ({ ...prev, email: undefined }));
            }}
            keyboardType="email-address"
            autoCapitalize="none"
            autoComplete="email"
            accessibilityLabel="Correo institucional"
            placeholder="docente@unefa.cl"
            placeholderTextColor="#94a3b8"
          />
          {errors.email ? (
            <Text className="mt-1 text-[11px] font-bold text-unefa-red">{errors.email}</Text>
          ) : null}
        </View>

        {/* Contraseña */}
        <View className="mb-5">
          <Text className="mb-1.5 text-[13px] font-bold text-neutral-950">Contraseña *</Text>
          <View className="relative justify-center">
            <TextInput
              className="h-12 rounded-xl border border-slate-300 bg-slate-50 px-3.5 pr-16 text-sm text-neutral-950"
              value={password}
              onChangeText={(value) => {
                setPassword(value);
                if (errors.password) setErrors((prev) => ({ ...prev, password: undefined }));
              }}
              secureTextEntry={!showPassword}
              autoComplete="new-password"
              accessibilityLabel="Contraseña"
              placeholder="Mínimo 8 caracteres"
              placeholderTextColor="#94a3b8"
            />
            <Pressable
              className="absolute right-2.5 px-2 py-1.5"
              onPress={() => setShowPassword((current) => !current)}
              accessibilityRole="button"
              accessibilityLabel={showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'}>
              {showPassword ? (
                <EyeOff size={18} color={UnefaColors.blue} />
              ) : (
                <Eye size={18} color={UnefaColors.blue} />
              )}
            </Pressable>
          </View>
          {errors.password ? (
            <Text className="mt-1 text-[11px] font-bold text-unefa-red">{errors.password}</Text>
          ) : null}
        </View>

        <Pressable
          className="items-center rounded-[14px] py-4 shadow-sm"
          style={{ backgroundColor: UnefaColors.gold }}
          onPress={handleSave}
          accessibilityRole="button"
          accessibilityLabel="Registrar profesor">
          <Text className="text-[15px] font-black text-unefa-navy">Registrar profesor</Text>
        </Pressable>

        {!successMessage && Object.keys(errors).length > 0 ? (
          <View className="mt-3 flex-row items-center gap-2" accessibilityRole="alert">
            <AlertCircle size={14} color={UnefaColors.red} />
            <Text className="text-[11px] font-bold text-unefa-red">
              Revisa los campos marcados antes de registrar.
            </Text>
          </View>
        ) : null}
      </View>

      {/* Lista de profesores agregados en la sesión */}
      {addedProfessors.length > 0 && (
        <View className="bg-white rounded-[18px] p-4 border border-slate-200">
          <Text className="text-[10px] font-black tracking-widest uppercase mb-0.5" style={{ color: AMBER }}>
            DOCENTES REGISTRADOS
          </Text>
          <Text className="text-base font-black text-slate-900 mb-2.5">
            {addedProfessors.length} agregado{addedProfessors.length > 1 ? 's' : ''} en esta sesión
          </Text>

          <View className="gap-2">
            {addedProfessors.map((prof) => (
              <View key={prof.id} className="rounded-xl border border-slate-200 bg-slate-50 p-3">
                <View className="flex-row items-center justify-between mb-1">
                  <Text numberOfLines={1} className="flex-1 text-[13px] font-black text-slate-900">
                    {prof.fullName}
                  </Text>
                  <View className="px-2 py-0.5 rounded-lg" style={{ backgroundColor: 'rgba(180, 83, 9, 0.1)' }}>
                    <Text className="text-[10px] font-black text-amber-700">Sección {prof.section}</Text>
                  </View>
                </View>
                <Text className="text-[11px] font-semibold text-slate-500">{prof.subject}</Text>
                <Text className="text-[11px] text-slate-400">
                  {prof.cedula} · {prof.email}
                </Text>
              </View>
            ))}
          </View>
        </View>
      )}
    </View>
  );
}
