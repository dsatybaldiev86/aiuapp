import type { AvatarProps } from '@nuxt/ui'

export type UserStatus = 'subscribed' | 'unsubscribed' | 'bounced'
export type SaleStatus = 'paid' | 'failed' | 'refunded'
export type StudentStatus = 'active' | 'inactive' | 'graduated' | 'suspended'
export type Gender = 'male' | 'female' | 'other'
export type Department = 'COM' | 'MAT' | 'EEAIR' | 'IEMIT'
export type GradingType = 'regular' | 'pass_fail' | 'audit'

export interface CourseRef {
  id: number
  code: string
  title_en: string
}

export interface Course {
  id: number
  code: string
  credits: number
  title_en: string
  department: Department
  grading_type: GradingType
  grading_type_label: string
  manually_entering_grade: boolean
  prerequisites_one_of: CourseRef[]
  prerequisites_all: CourseRef[]
  created_at: string
}

export interface RoleOption {
  id: number
  slug: string
  name: string
}

export interface ManagedUser {
  id: number
  user_id: string | null
  username: string | null
  name: string
  first_name: string
  middle_name: string | null
  last_name: string
  email: string
  phone: string | null
  gender: 'male' | 'female' | null
  date_of_birth: string | null
  is_married: boolean
  status: 'active' | 'inactive'
  department: string | null
  nationality_id: number | null
  nationality?: string | null
  roles: RoleOption[]
  created_at: string
}

export interface User {
  id: number
  name: string
  email: string
  avatar?: AvatarProps
  status: UserStatus
  location: string
}

export interface Mail {
  id: number
  unread?: boolean
  from: User
  subject: string
  body: string
  date: string
}

export interface Student {
  id: number
  student_number: string
  first_name: string
  last_name: string
  gender: Gender
  date_of_birth: string
  nationality_id: number
  email: string
  phone: string
  photo_url: string
  status: StudentStatus
  department: Department
  supervisor_id?: number | null
  supervisor?: string | null
  has_credentials?: boolean
  username?: string | null
  created_at: string
  updated_at: string
}

export interface Nationality {
  id: number
  name: string
}

export interface Member {
  name: string
  username: string
  role: 'member' | 'owner'
  avatar: AvatarProps
}

export interface Stat {
  title: string
  icon: string
  value: number | string
  variation: number
  formatter?: (value: number) => string
}

export interface Sale {
  id: string
  date: string
  status: SaleStatus
  email: string
  amount: number
}

export interface Notification {
  id: number
  unread?: boolean
  sender: User
  body: string
  date: string
}

export interface UserOption {
  id: number
  code: string | null
  name: string
  roles: string[]
}

export interface CourseSection {
  id: number
  course_id: number
  course_code: string
  course_title: string
  section_number: number
  course_section: string
  instructor_id: number | null
  instructor: string | null
  supervisor_id: number | null
  supervisor: string | null
  restrict_group: string | null
  suggestion_group: string | null
  faculty: string | null
  available_seats: number
  registers: number
  semester_id: number
  semester: string
  created_at: string
}

export interface Semester {
  id: number
  term: 'spring' | 'summer' | 'fall'
  year: number
  is_current: boolean
  name: string
}

export type Period = 'daily' | 'weekly' | 'monthly'

export interface Range {
  start: Date
  end: Date
}
